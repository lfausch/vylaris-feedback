<?php

namespace App\Http\Controllers\Admin;

use App\Models\ChangelogEntry;
use App\Models\Project;
use App\Services\Audit;
use App\Services\GitHub;
use App\Services\Maintenance;
use App\Services\Uploads;
use Illuminate\Http\Request;
use Throwable;

class ChangelogController extends AdminController
{
    public const CATEGORIES = ['feature', 'improvement', 'fix', 'security', 'other'];

    private function find(Project $project, int $id): ChangelogEntry
    {
        return $project->changelogEntries()->findOrFail($id)->setRelation('project', $project);
    }

    public function index(Project $project)
    {
        $this->need($project, 'changelog.publish');

        return view('admin.changelog.index', ['project' => $project, 'entries' => $project->changelogEntries()->orderByDesc('created_at')->paginate(30), 'github' => $project->integration('github')]);
    }

    private function form(Project $project, ChangelogEntry $entry)
    {
        $this->need($project, 'changelog.publish');

        return view('admin.changelog.form', [
            'project' => $project, 'entry' => $entry,
            'feedback' => $project->feedback()->whereNull('merged_into_id')->orderByDesc('completed_at')->orderByDesc('votes_count')->limit(400)->get(),
            'items' => $project->roadmapItems()->orderByDesc('id')->limit(200)->get(),
        ]);
    }

    public function create(Project $project)
    {
        return $this->form($project, new ChangelogEntry(['status' => 'draft', 'category' => 'feature']));
    }

    public function edit(Project $project, int $entry)
    {
        return $this->form($project, $this->find($project, $entry));
    }

    private function save(Request $request, Project $project, ?ChangelogEntry $entry)
    {
        $this->need($project, 'changelog.publish');
        $data = $request->validate([
            'title' => 'required|string|max:160', 'body' => 'required|string|max:20000', 'version' => 'nullable|string|max:40',
            'category' => 'required|in:'.implode(',', self::CATEGORIES), 'status' => 'required|in:draft,scheduled,published',
            'published_at' => 'nullable|date|required_if:status,scheduled',
            'feedback' => 'nullable|array', 'items' => 'nullable|array', 'attachments' => 'nullable|array', 'attachments.*' => 'file', 'remove' => 'nullable|array',
        ]);
        $files = $request->file('attachments', []);
        Uploads::check($files);
        $fields = collect($data)->only('title', 'body', 'version', 'category', 'status', 'published_at')->all();
        $fields['published_at'] = match ($data['status']) {
            'draft' => null,
            'published' => $data['published_at'] ?? $entry?->published_at ?? now(),
            default => $data['published_at'],
        };
        if ($data['status'] === 'published' && \Illuminate\Support\Carbon::parse($fields['published_at'])->isFuture()) {
            $fields['status'] = 'scheduled';
        }
        if (! $entry) {
            $entry = $project->changelogEntries()->create($fields + ['user_id' => $request->user()->id]);
        } else {
            $entry->update($fields);
        }
        $entry->feedback()->sync($project->feedback()->whereIn('id', (array) ($data['feedback'] ?? []))->pluck('id'));
        $entry->roadmapItems()->sync($project->roadmapItems()->whereIn('id', (array) ($data['items'] ?? []))->pluck('id'));
        foreach ($entry->attachments()->whereIn('id', (array) ($data['remove'] ?? []))->get() as $attachment) {
            Uploads::delete($attachment);
        }
        foreach ($files as $file) {
            Uploads::store($file, $project->id, ['changelog_entry_id' => $entry->id]);
        }
        $entry->setRelation('project', $project);
        if ($entry->isLive()) {
            Maintenance::announce($entry);
        }
        Audit::log('changelog.'.$entry->status, $project, $entry->title);

        return redirect()->route('admin.changelog', $project)->with('status', __('Gespeichert.'));
    }

    public function store(Request $request, Project $project)
    {
        return $this->save($request, $project, null);
    }

    public function update(Request $request, Project $project, int $entry)
    {
        return $this->save($request, $project, $this->find($project, $entry));
    }

    public function destroy(Project $project, int $entry)
    {
        $this->need($project, 'changelog.publish');
        $row = $this->find($project, $entry);
        Audit::log('changelog.deleted', $project, $row->title);
        $row->delete();

        return redirect()->route('admin.changelog', $project)->with('status', __('Gelöscht.'));
    }

    public function import(Project $project)
    {
        $this->need($project, 'changelog.publish');
        $integration = $project->integration('github');
        abort_unless($integration, 422);
        try {
            $count = GitHub::importReleases($project, $integration, auth()->id());
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['github' => __('GitHub hat die Anfrage abgelehnt. Prüfe Repository und Token.')]);
        }

        return back()->with('status', __(':count Entwürfe importiert.', ['count' => $count]));
    }
}
