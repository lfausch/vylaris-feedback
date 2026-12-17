<?php

namespace App\Http\Controllers\Admin;

use App\Http\Middleware\Prepare;
use App\Models\Project;
use App\Services\Audit;
use App\Services\Uploads;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SettingsController extends AdminController
{
    public function general(Project $project)
    {
        $this->need($project, 'project.settings');

        return view('admin.settings', ['project' => $project, 'locales' => Prepare::LOCALES]);
    }

    public function updateGeneral(Request $request, Project $project)
    {
        $this->need($project, 'project.settings');
        $data = $request->validate([
            'name' => 'required|string|max:120', 'description' => 'nullable|string|max:1000',
            'slug' => ['required', 'alpha_dash:ascii', 'max:60', Rule::unique('projects')->ignore($project->id)],
            'accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'locale' => ['required', Rule::in(array_keys(Prepare::LOCALES))],
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,gif,webp|max:2048', 'remove_logo' => 'nullable|boolean',
        ]);
        $fields = collect($data)->only('name', 'description', 'slug', 'accent', 'locale')->all();
        if ($request->hasFile('logo')) {
            $fields['logo_path'] = Uploads::image($request->file('logo'), 'logos', $project->logo_path);
        } elseif ($request->boolean('remove_logo') && $project->logo_path) {
            Storage::disk('local')->delete($project->logo_path);
            $fields['logo_path'] = null;
        }
        $project->update($fields + ['settings' => ['show_vylaris_branding' => $request->boolean('show_vylaris_branding')]]);
        Audit::log('project.updated', $project, $project->name);

        return redirect()->route('admin.settings', $project)->with('status', __('Gespeichert.'));
    }

    public function destroy(Request $request, Project $project)
    {
        abort_unless(Access::isOrgAdmin($request->user(), $project->organization_id), 403);
        $request->validate(['confirm' => ['required', Rule::in([$project->name])]]);
        Audit::log('project.deleted', null, $project->name, organizationId: $project->organization_id);
        $project->delete();

        return redirect()->route('admin.organization', $project->organization_id)->with('status', __('Projekt gelöscht.'));
    }

    public function members(Project $project)
    {
        $this->need($project, 'members.manage');
        $overrides = $project->rolePermissions()->get()->keyBy(fn ($r) => $r->role.'|'.$r->permission);
        $matrix = [];
        foreach (array_diff(Access::ROLES, ['admin']) as $role) {
            foreach (Access::PERMISSIONS as $permission) {
                $matrix[$role][$permission] = $overrides->get($role.'|'.$permission)?->allowed ?? in_array($permission, Access::defaults($role), true);
            }
        }

        return view('admin.members', ['project' => $project, 'members' => $project->members()->with('user')->get(), 'matrix' => $matrix]);
    }

    public function addMember(Request $request, Project $project)
    {
        $this->need($project, 'members.manage');
        $data = $request->validate(['email' => 'required|email|max:190', 'role' => ['required', Rule::in(Access::ROLES)]]);
        $user = $this->userByEmail($data['email']);
        // Nur Projektadministratoren vergeben oder ändern die Administratorrolle.
        $existing = $project->members()->where('user_id', $user->id)->first();
        abort_if(($data['role'] === 'admin' || $existing?->role === 'admin') && Access::role($request->user(), $project) !== 'admin', 403);
        $project->members()->updateOrCreate(['user_id' => $user->id], ['role' => $data['role']]);
        Audit::log('member.saved', $project, $user->name, ['role' => $data['role']]);
        if (! $existing) {
            $this->notifyMember($project, $user);
        }

        return back()->with('status', __('Mitglied gespeichert.'));
    }

    private function notifyMember(Project $project, \App\Models\User $user): void
    {
        $text = __('Du hast jetzt Zugriff auf das Projekt «:project». Melde dich hier an:', ['project' => $project->name])."\n".route('login');
        try {
            Mail::raw($text, fn ($m) => $m->to($user->email)->subject(__('Neuer Zugriff: :project', ['project' => $project->name])));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function removeMember(Project $project, int $member)
    {
        $this->need($project, 'members.manage');
        $row = $project->members()->with('user')->findOrFail($member);
        abort_if($row->role === 'admin' && Access::role(auth()->user(), $project) !== 'admin', 403);
        Audit::log('member.removed', $project, $row->user->name);
        $row->delete();

        return back()->with('status', __('Mitglied entfernt.'));
    }

    public function permissions(Request $request, Project $project)
    {
        // Die Rechtematrix ist Administratoren vorbehalten (keine Selbstvergabe).
        abort_unless(Access::role($request->user(), $project) === 'admin', 403);
        foreach (array_diff(Access::ROLES, ['admin']) as $role) {
            foreach (Access::PERMISSIONS as $permission) {
                $allowed = $request->boolean('p.'.$role.'.'.str_replace('.', '_', $permission));
                $key = ['project_id' => $project->id, 'role' => $role, 'permission' => $permission];
                if ($allowed === in_array($permission, Access::defaults($role), true)) {
                    \App\Models\RolePermission::where($key)->delete();
                } else {
                    \App\Models\RolePermission::updateOrCreate($key, ['allowed' => $allowed]);
                }
            }
        }
        Audit::log('permissions.updated', $project);

        return back()->with('status', __('Gespeichert.'));
    }
}
