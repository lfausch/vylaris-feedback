<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\Project;
use App\Models\Survey;
use App\Services\Audit;
use App\Services\Projects;
use App\Models\SurveyInvitation;
use App\Models\SurveyResponse;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Dashboard und Organisationen. */
class OverviewController extends AdminController
{
    private function organizationQuery()
    {
        $user = auth()->user();

        return Organization::query()->when(! $user->is_superadmin, fn ($q) => $q->whereIn('id', $user->organizationMemberships()->select('organization_id')));
    }

    private function manage(Organization $organization): void
    {
        abort_unless(Access::isOrgAdmin(auth()->user(), $organization->id), 404);
    }

    public function dashboard()
    {
        $user = auth()->user();
        $projects = Access::manageableProjects($user)->with('organization')->withCount('surveys')->orderBy('name')->get();
        abort_unless($projects->isNotEmpty() || $user->is_superadmin || $user->organizationMemberships()->where('role', 'admin')->exists(), 403);
        $ids = $projects->filter(fn ($p) => Access::can($user, $p, 'surveys.results'))->pluck('id')->all();
        $since = now()->subDays(30);
        $responses = SurveyResponse::whereIn('survey_id', Survey::whereIn('project_id', $ids)->select('id'))->where('created_at', '>=', $since);

        return view('admin.dashboard', [
            'projects' => $projects,
            'stats' => [
                'surveys' => Survey::whereIn('project_id', $ids)->where('status', 'active')->count(),
                'invited' => SurveyInvitation::whereIn('survey_id', Survey::whereIn('project_id', $ids)->select('id'))->where('created_at', '>=', $since)->count(),
                'answered' => (clone $responses)->count(),
                'low' => (clone $responses)->where('low', true)->count(),
            ],
            'activity' => AuditLog::whereIn('project_id', $ids)->with('user', 'project')->orderByDesc('id')->limit(12)->get(),
        ]);
    }

    public function organizations()
    {
        return view('admin.organizations', ['organizations' => $this->organizationQuery()->withCount('projects', 'members')->orderBy('name')->get()]);
    }

    public function storeOrganization(Request $request)
    {
        abort_unless(auth()->user()->is_superadmin, 403);
        $data = $request->validate(['name' => 'required|string|max:120', 'description' => 'nullable|string|max:500']);
        $organization = Organization::create($data + ['slug' => self::uniqueSlug(Organization::class, $data['name'])]);
        $organization->members()->create(['user_id' => auth()->id(), 'role' => 'admin']);
        Audit::log('organization.created', null, $organization->name, organizationId: $organization->id);

        return redirect()->route('admin.organization', $organization)->with('status', __('Organisation angelegt.'));
    }

    public function organization(Organization $organization)
    {
        $this->manage($organization);

        return view('admin.organization', [
            'organization' => $organization,
            'projects' => $organization->projects()->orderBy('name')->get(),
            'members' => $organization->members()->with('user')->get(),
        ]);
    }

    public function updateOrganization(Request $request, Organization $organization)
    {
        $this->manage($organization);
        $organization->update($request->validate(['name' => 'required|string|max:120', 'description' => 'nullable|string|max:500',
            'survey_sender_name' => ['nullable', 'string', 'max:120', 'not_regex:/[\r\n]/'], 'survey_reply_to' => 'nullable|email|max:190']));
        Audit::log('organization.updated', null, $organization->name, organizationId: $organization->id);

        return back()->with('status', __('Gespeichert.'));
    }

    public function destroyOrganization(Request $request, Organization $organization)
    {
        abort_unless(auth()->user()->is_superadmin, 403);
        $request->validate(['confirm' => ['required', Rule::in([$organization->name])]]);
        if ($organization->projects()->exists()) {
            return back()->withErrors(['confirm' => __('Lösche zuerst alle Projekte der Organisation.')]);
        }
        Audit::log('organization.deleted', null, $organization->name);
        $organization->delete();

        return redirect()->route('admin.organizations')->with('status', __('Organisation gelöscht.'));
    }

    public function addMember(Request $request, Organization $organization)
    {
        $this->manage($organization);
        $data = $request->validate(['email' => 'required|email|max:190', 'role' => 'required|in:admin,member']);
        $user = $this->userByEmail($data['email']);
        $organization->members()->updateOrCreate(['user_id' => $user->id], ['role' => $data['role']]);
        Audit::log('organization.member_added', null, $user->name, ['role' => $data['role']], $organization->id);

        return back()->with('status', __('Mitglied hinzugefügt.'));
    }

    public function removeMember(Organization $organization, int $member)
    {
        $this->manage($organization);
        $row = $organization->members()->findOrFail($member);
        if ($row->role === 'admin' && $organization->members()->where('role', 'admin')->count() < 2 && ! auth()->user()->is_superadmin) {
            return back()->withErrors(['member' => __('Die Organisation braucht mindestens eine Administration.')]);
        }
        Audit::log('organization.member_removed', null, $row->user->name, organizationId: $organization->id);
        $row->delete();

        return back()->with('status', __('Mitglied entfernt.'));
    }

    public function storeProject(Request $request, Organization $organization)
    {
        $this->manage($organization);
        $data = $request->validate(['name' => 'required|string|max:120', 'description' => 'nullable|string|max:1000']);
        $project = Projects::create($organization, $data + ['slug' => self::uniqueSlug(Project::class, $data['name']), 'locale' => app()->getLocale()]);
        Audit::log('project.created', $project, $project->name);

        return redirect()->route('admin.settings', $project)->with('status', __('Projekt angelegt.'));
    }
}
