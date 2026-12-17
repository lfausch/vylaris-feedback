<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;
use App\Models\Project;
use App\Services\Stats;
use Illuminate\Http\Request;

class ProjectController extends AdminController
{
    public function dashboard(Project $project)
    {
        return view('admin.project', [
            'project' => $project,
            'stats' => Stats::collect([$project->id], 30),
            'recent' => $project->feedback()->with('status')->whereNull('merged_into_id')->latest()->limit(8)->get(),
            'pending' => $project->feedback()->where('approved', false)->count(),
            'reports' => $project->reports()->whereNull('resolved_at')->count(),
        ]);
    }

    public function stats(Request $request, Project $project)
    {
        $this->need($project, 'stats.view');
        $days = in_array($request->integer('days'), [7, 30, 90, 365], true) ? $request->integer('days') : 30;
        // Projektfilter nur über Projekte, deren Statistiken man sehen darf.
        $projects = \App\Support\Access::manageableProjects($request->user())->where('organization_id', $project->organization_id)->get()
            ->filter(fn ($p) => \App\Support\Access::can($request->user(), $p, 'stats.view'));
        $all = $request->query('scope') === 'all';

        return view('admin.stats', [
            'project' => $project, 'days' => $days, 'all' => $all,
            'stats' => Stats::collect($all ? $projects->pluck('id')->all() : [$project->id], $days,
                $all ? null : ($request->integer('category') ?: null), $all ? null : ($request->integer('status') ?: null)),
        ]);
    }

    public function audit(Project $project)
    {
        $this->need($project, 'project.settings');

        return view('admin.audit', ['project' => $project, 'logs' => AuditLog::where('project_id', $project->id)->with('user', 'project')->orderByDesc('id')->paginate(40)]);
    }
}
