<?php

namespace App\Http\Controllers\Admin;

use App\Models\Project;
use App\Models\RoadmapItem;
use App\Models\User;
use App\Services\Audit;
use App\Services\Notifier;
use App\Services\Webhooks;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoadmapController extends AdminController
{
    private function find(Project $project, int $id): RoadmapItem
    {
        return $project->roadmapItems()->findOrFail($id);
    }

    public function index(Project $project)
    {
        $this->need($project, 'roadmap.edit');

        return view('admin.roadmap.index', ['project' => $project, 'columns' => $project->roadmapColumns,
            'items' => $project->roadmapItems()->with('assignee')->withCount('feedback')->orderBy('position')->orderBy('id')->get()]);
    }

    private function form(Project $project, RoadmapItem $item)
    {
        $this->need($project, 'roadmap.edit');

        return view('admin.roadmap.form', [
            'project' => $project, 'item' => $item, 'columns' => $project->roadmapColumns,
            'team' => User::whereIn('id', $project->members()->whereIn('role', Access::TEAM)->select('user_id'))->orderBy('name')->get(),
            'feedback' => $project->feedback()->whereNull('merged_into_id')->whereNull('archived_at')->orderByDesc('votes_count')->limit(400)->get(),
            'entries' => $project->changelogEntries()->latest()->limit(100)->get(),
        ]);
    }

    public function create(Project $project)
    {
        return $this->form($project, new RoadmapItem(['visibility' => 'public']));
    }

    public function edit(Project $project, int $item)
    {
        return $this->form($project, $this->find($project, $item));
    }

    private function save(Request $request, Project $project, ?RoadmapItem $item)
    {
        $this->need($project, 'roadmap.edit');
        $data = $request->validate([
            'title' => 'required|string|max:160', 'description' => 'nullable|string|max:10000',
            'roadmap_column_id' => ['required', Rule::in($project->roadmapColumns->pluck('id'))],
            'assignee_id' => ['nullable', Rule::in($project->members()->whereIn('role', Access::TEAM)->pluck('user_id'))],
            'start_date' => 'nullable|date', 'end_date' => 'nullable|date|after_or_equal:start_date',
            'visibility' => 'required|in:public,private',
            'feedback' => 'nullable|array', 'entries' => 'nullable|array', 'notify' => 'nullable|boolean',
        ]);
        $fields = collect($data)->except('feedback', 'entries', 'notify')->all();
        $new = ! $item;
        if ($new) {
            $item = $project->roadmapItems()->create($fields + ['position' => (int) $project->roadmapItems()->max('position') + 1]);
        } else {
            $item->update($fields);
        }
        // Nur Verknüpfungen innerhalb desselben Projekts.
        $item->feedback()->sync($project->feedback()->whereIn('id', (array) ($data['feedback'] ?? []))->pluck('id'));
        $item->changelogEntries()->sync($project->changelogEntries()->whereIn('id', (array) ($data['entries'] ?? []))->pluck('id'));
        $item->load('column', 'feedback');
        if ($item->visibility === 'public') {
            Webhooks::dispatch($project, $new ? 'roadmap.created' : 'roadmap.updated', Webhooks::roadmap($item));
        }
        if ($request->boolean('notify')) {
            Notifier::roadmapChanged($item, $project);
        }
        Audit::log($new ? 'roadmap.created' : 'roadmap.updated', $project, $item->title);

        return redirect()->route('admin.roadmap', $project)->with('status', __('Gespeichert.'));
    }

    public function store(Request $request, Project $project)
    {
        return $this->save($request, $project, null);
    }

    public function update(Request $request, Project $project, int $item)
    {
        return $this->save($request, $project, $this->find($project, $item));
    }

    /** Verschieben per Drag-and-drop oder Pfeiltasten. */
    public function move(Request $request, Project $project, int $item)
    {
        $this->need($project, 'roadmap.edit');
        $item = $this->find($project, $item);
        $data = $request->validate(['column' => ['required', Rule::in($project->roadmapColumns->pluck('id'))], 'position' => 'required|integer|min:0']);
        $changed = $item->roadmap_column_id !== (int) $data['column'];
        $siblings = $project->roadmapItems()->where('roadmap_column_id', $data['column'])->whereKeyNot($item->id)->orderBy('position')->orderBy('id')->get()->all();
        $item->roadmap_column_id = (int) $data['column'];
        array_splice($siblings, min($data['position'], count($siblings)), 0, [$item]);
        foreach ($siblings as $i => $row) {
            $row->position = $i;
            $row->save();
        }
        if ($changed && $item->visibility === 'public') {
            Webhooks::dispatch($project, 'roadmap.updated', Webhooks::roadmap($item->load('column')));
        }

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function destroy(Project $project, int $item)
    {
        $this->need($project, 'roadmap.edit');
        $row = $this->find($project, $item);
        Audit::log('roadmap.deleted', $project, $row->title);
        $row->delete();

        return redirect()->route('admin.roadmap', $project)->with('status', __('Gelöscht.'));
    }
}
