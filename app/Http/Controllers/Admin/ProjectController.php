<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;
use App\Models\Project;

class ProjectController extends AdminController
{
    public function show(Project $project)
    {
        return redirect()->route('admin.surveys', $project);
    }

    public function audit(Project $project)
    {
        $this->need($project, 'project.settings');

        return view('admin.audit', ['project' => $project, 'logs' => AuditLog::where('project_id', $project->id)->with('user', 'project')->orderByDesc('id')->paginate(40)]);
    }
}
