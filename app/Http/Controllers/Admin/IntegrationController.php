<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Webhook;
use App\Services\Audit;
use App\Services\Webhooks;
use App\Support\SafeUrl;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class IntegrationController extends Controller
{
    public function index()
    {
        return view('admin.integrations', [
            'webhooks' => Webhook::with(['deliveries' => fn ($q) => $q->orderByDesc('id')->limit(100)])->get(),
            'events' => Webhooks::EVENTS,
            'tokens' => ApiToken::with('user')->latest()->get(),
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

    public function storeWebhook(Request $request)
    {
        $secret = 'whsec_'.Str::random(32);
        Webhook::create($this->webhookData($request) + ['secret' => $secret]);
        Audit::log('webhook.created', parse_url($request->input('url'), PHP_URL_HOST));

        return back()->with('secret', $secret);
    }

    public function updateWebhook(Request $request, int $webhook)
    {
        Webhook::findOrFail($webhook)->update($this->webhookData($request));
        Audit::log('webhook.updated');

        return back()->with('status', __('Gespeichert.'));
    }

    public function testWebhook(int $webhook)
    {
        $hook = Webhook::findOrFail($webhook);
        $delivery = $hook->deliveries()->create([
            'uuid' => (string) Str::uuid(), 'event' => 'ping', 'next_attempt_at' => now(),
            'payload' => json_encode(['event' => 'ping', 'created_at' => now()->toIso8601String()]),
        ]);
        Webhooks::deliver($delivery);
        $delivery->refresh();

        return $delivery->status === 'ok' ? back()->with('status', __('Test erfolgreich.'))
            : back()->withErrors(['webhook' => __('Test fehlgeschlagen: :info', ['info' => $delivery->response_code ?: $delivery->response])]);
    }

    public function destroyWebhook(int $webhook)
    {
        Webhook::findOrFail($webhook)->delete();
        Audit::log('webhook.deleted');

        return back()->with('status', __('Gelöscht.'));
    }

    public function storeToken(Request $request)
    {
        $name = $request->validate(['name' => 'required|string|max:80'])['name'];
        $plain = 'vf_'.Str::random(40);
        ApiToken::create(['name' => $name, 'user_id' => $request->user()->id, 'token_hash' => hash('sha256', $plain), 'can_write' => $request->boolean('can_write')]);
        Audit::log('token.created', $name);

        return back()->with('secret', $plain);
    }

    public function destroyToken(int $token)
    {
        ApiToken::findOrFail($token)->delete();
        Audit::log('token.deleted');

        return back()->with('status', __('Gelöscht.'));
    }
}
