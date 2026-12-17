<?php

namespace App\Http\Controllers\Admin;

use App\Models\Project;
use App\Services\Audit;
use App\Services\Webhooks;
use App\Support\SafeUrl;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class IntegrationController extends AdminController
{
    public function index(Project $project)
    {
        $this->need($project, 'integrations.manage');

        return view('admin.integrations', [
            'project' => $project,
            'webhooks' => $project->webhooks()->with(['deliveries' => fn ($q) => $q->orderByDesc('id')->limit(100)])->get(),
            'events' => Webhooks::EVENTS,
            'github' => $project->integrations()->where('type', 'github')->first(),
            'tokens' => $project->apiTokens()->with('user')->latest()->get(),
        ]);
    }

    private function webhookData(Request $request): array
    {
        $data = $request->validate([
            'url' => ['required', 'url:http,https', 'max:500', function ($a, $v, $fail) {
                if (! SafeUrl::resolve($v, Settings::get('webhooks.allow_private') === '1')) {
                    $fail(__('Zieladresse ist nicht erlaubt.'));
                }
            }],
            'events' => 'required|array|min:1', 'events.*' => Rule::in(Webhooks::EVENTS),
        ]);
        $data['active'] = $request->boolean('active');

        return $data;
    }

    public function storeWebhook(Request $request, Project $project)
    {
        $this->need($project, 'integrations.manage');
        $secret = 'whsec_'.Str::random(32);
        $project->webhooks()->create($this->webhookData($request) + ['secret' => $secret]);
        Audit::log('webhook.created', $project, parse_url($request->input('url'), PHP_URL_HOST));

        return back()->with('secret', $secret);
    }

    public function updateWebhook(Request $request, Project $project, int $webhook)
    {
        $this->need($project, 'integrations.manage');
        $project->webhooks()->findOrFail($webhook)->update($this->webhookData($request));
        Audit::log('webhook.updated', $project);

        return back()->with('status', __('Gespeichert.'));
    }

    public function testWebhook(Project $project, int $webhook)
    {
        $this->need($project, 'integrations.manage');
        $hook = $project->webhooks()->findOrFail($webhook);
        $delivery = $hook->deliveries()->create([
            'uuid' => (string) Str::uuid(), 'event' => 'ping', 'next_attempt_at' => now(),
            'payload' => json_encode(['event' => 'ping', 'project' => $project->slug, 'created_at' => now()->toIso8601String()]),
        ]);
        Webhooks::deliver($delivery);
        $delivery->refresh();

        return $delivery->status === 'ok' ? back()->with('status', __('Test erfolgreich.'))
            : back()->withErrors(['webhook' => __('Test fehlgeschlagen: :info', ['info' => $delivery->response_code ?: $delivery->response])]);
    }

    public function destroyWebhook(Project $project, int $webhook)
    {
        $this->need($project, 'integrations.manage');
        $project->webhooks()->findOrFail($webhook)->delete();
        Audit::log('webhook.deleted', $project);

        return back()->with('status', __('Gelöscht.'));
    }

    public function github(Request $request, Project $project)
    {
        $this->need($project, 'integrations.manage');
        $existing = $project->integrations()->where('type', 'github')->first();
        $statuses = Rule::in($project->statuses->pluck('id'));
        $data = $request->validate([
            'repo' => ['required', 'regex:~^[\w.-]+/[\w.-]+$~'], 'token' => [$existing ? 'nullable' : 'required', 'string', 'max:200'],
            'closed_status_id' => ['nullable', $statuses], 'reopened_status_id' => ['nullable', $statuses],
        ]);
        // Beim Wechsel des Repositories muss das Token neu eingegeben werden.
        if ($existing && empty($data['token']) && $existing->config['repo'] !== $data['repo']) {
            return back()->withErrors(['token' => __('Bitte gib das Token für das neue Repository ein.')]);
        }
        $config = [
            'repo' => $data['repo'], 'token' => $data['token'] ?: $existing->config['token'],
            'closed_status_id' => $data['closed_status_id'] ?? null, 'reopened_status_id' => $data['reopened_status_id'] ?? null,
            'webhook_secret' => $existing->config['webhook_secret'] ?? Str::random(40),
        ];
        $project->integrations()->updateOrCreate(['type' => 'github'], ['config' => $config, 'active' => true]);
        Audit::log('github.saved', $project, $data['repo']);

        return back()->with('status', __('Gespeichert.'));
    }

    public function removeGithub(Project $project)
    {
        $this->need($project, 'integrations.manage');
        $project->integrations()->where('type', 'github')->delete();
        Audit::log('github.removed', $project);

        return back()->with('status', __('Gelöscht.'));
    }

    public function storeToken(Request $request, Project $project)
    {
        $this->need($project, 'integrations.manage');
        $name = $request->validate(['name' => 'required|string|max:80'])['name'];
        $plain = 'vf_'.Str::random(40);
        $project->apiTokens()->create(['name' => $name, 'user_id' => $request->user()->id, 'token_hash' => hash('sha256', $plain), 'can_write' => $request->boolean('can_write')]);
        Audit::log('token.created', $project, $name);

        return back()->with('secret', $plain);
    }

    public function destroyToken(Project $project, int $token)
    {
        $this->need($project, 'integrations.manage');
        $project->apiTokens()->findOrFail($token)->delete();
        Audit::log('token.deleted', $project);

        return back()->with('status', __('Gelöscht.'));
    }

    public function widgets(Project $project)
    {
        $this->need($project, 'project.settings');

        return view('admin.widgets', ['project' => $project]);
    }
}
