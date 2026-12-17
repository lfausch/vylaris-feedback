<?php

namespace App\Http\Controllers\Admin;

use App\Http\Middleware\Prepare;
use App\Models\Project;
use App\Services\Audit;
use App\Services\Notifier;
use App\Services\Uploads;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SettingsController extends AdminController
{
    private const FLAGS = ['login_required_to_view', 'anonymous_voting', 'voting_enabled', 'voting_closed_locked', 'comments_enabled',
        'moderate_feedback', 'guest_feedback', 'attachments_enabled', 'notify_team_new_feedback', 'show_vylaris_branding'];

    public function general(Project $project)
    {
        $this->need($project, 'project.settings');

        return view('admin.settings', ['project' => $project, 'flags' => self::FLAGS, 'locales' => Prepare::LOCALES]);
    }

    public function updateGeneral(Request $request, Project $project)
    {
        $this->need($project, 'project.settings');
        $data = $request->validate([
            'name' => 'required|string|max:120', 'description' => 'nullable|string|max:1000',
            'slug' => ['required', 'alpha_dash:ascii', 'max:60', Rule::unique('projects')->ignore($project->id)],
            'accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'visibility' => 'required|in:public,private',
            'locale' => ['required', Rule::in(array_keys(Prepare::LOCALES))],
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,gif,webp|max:2048', 'remove_logo' => 'nullable|boolean',
            'allowed_domains' => 'nullable|string|max:2000',
        ]);
        $domains = collect(preg_split('/[\s,]+/', strtolower((string) ($data['allowed_domains'] ?? '')), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($d) => rtrim($d, '/'))->filter(fn ($d) => preg_match('~^(https?://)?(\*\.)?[a-z0-9.-]+(:\d+)?$~', $d))->unique()->values()->all();
        $settings = ['allowed_domains' => $domains];
        foreach (self::FLAGS as $flag) {
            $settings[$flag] = $request->boolean('flags.'.$flag);
        }
        $fields = collect($data)->only('name', 'description', 'slug', 'accent', 'visibility', 'locale')->all();
        if ($request->hasFile('logo')) {
            $fields['logo_path'] = Uploads::image($request->file('logo'), 'logos', $project->logo_path);
        } elseif ($request->boolean('remove_logo') && $project->logo_path) {
            Storage::disk('local')->delete($project->logo_path);
            $fields['logo_path'] = null;
        }
        $project->update($fields + ['settings' => $settings]);
        Audit::log('project.updated', $project, $project->name, ['visibility' => $project->visibility]);

        return redirect()->route('admin.settings', $project)->with('status', __('Gespeichert.'));
    }

    public function destroy(Request $request, Project $project)
    {
        abort_unless(Access::isOrgAdmin($request->user(), $project->organization_id), 403);
        $request->validate(['confirm' => ['required', Rule::in([$project->name])]]);
        Audit::log('project.deleted', null, $project->name, organizationId: $project->organization_id);
        Storage::disk('local')->deleteDirectory("attachments/{$project->id}");
        DB::transaction(function () use ($project) {
            // Reihenfolge wegen der Fremdschlüssel auf Status, Board und Spalte.
            $project->roadmapItems()->withTrashed()->forceDelete();
            $project->feedback()->withTrashed()->forceDelete();
            $project->delete();
        });

        return redirect()->route('admin.organization', $project->organization_id)->with('status', __('Projekt gelöscht.'));
    }

    /** kind => [Relation, Regeln] */
    private function kinds(): array
    {
        $color = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];

        return [
            'statuses' => ['statuses', ['name' => 'required|string|max:80', 'color' => $color, 'position' => 'required|integer|min:0|max:999', 'is_closed' => 'boolean', 'is_done' => 'boolean', 'is_default' => 'boolean', 'active' => 'boolean']],
            'categories' => ['categories', ['name' => 'required|string|max:80', 'color' => $color, 'position' => 'required|integer|min:0|max:999']],
            'boards' => ['boards', ['name' => 'required|string|max:80', 'description' => 'nullable|string|max:500', 'visibility' => 'required|in:public,private', 'position' => 'required|integer|min:0|max:999']],
            'columns' => ['roadmapColumns', ['name' => 'required|string|max:80', 'color' => $color, 'position' => 'required|integer|min:0|max:999']],
            'tags' => ['tags', ['name' => 'required|string|max:40']],
        ];
    }

    public function taxonomy(Project $project)
    {
        $this->need($project, 'project.settings');

        return view('admin.taxonomy', ['project' => $project]);
    }

    private function validated(Request $request, string $kind): array
    {
        $rules = $this->kinds()[$kind][1];
        foreach (['is_closed', 'is_done', 'is_default', 'active'] as $flag) {
            if (isset($rules[$flag])) {
                $request->merge([$flag => $request->boolean($flag)]);
            }
        }

        return $request->validate($rules);
    }

    public function storeTerm(Request $request, Project $project, string $kind)
    {
        $this->need($project, 'project.settings');
        $data = $this->validated($request, $kind);
        $relation = $project->{$this->kinds()[$kind][0]}();
        if ($kind === 'boards') {
            $data['slug'] = self::uniqueSlug(\App\Models\Board::class, $data['name'], ['project_id' => $project->id]);
        }
        if ($kind === 'tags') {
            $relation->firstOrCreate(['name' => $data['name']]);
        } else {
            $term = $relation->create($data);
            $this->singleDefault($project, $kind, $term);
        }
        Audit::log($kind.'.created', $project, $data['name']);

        return back()->with('status', __('Gespeichert.'));
    }

    public function updateTerm(Request $request, Project $project, string $kind, int $id)
    {
        $this->need($project, 'project.settings');
        $term = $project->{$this->kinds()[$kind][0]}()->findOrFail($id);
        $data = $this->validated($request, $kind);
        if ($kind === 'statuses' && $term->is_default) {
            $data['is_default'] = true;
            $data['active'] = true;
        }
        $term->update($data);
        $this->singleDefault($project, $kind, $term);
        Audit::log($kind.'.updated', $project, $term->name);

        return back()->with('status', __('Gespeichert.'));
    }

    private function singleDefault(Project $project, string $kind, $term): void
    {
        if ($kind === 'statuses' && $term->is_default) {
            $project->statuses()->whereKeyNot($term->id)->update(['is_default' => false]);
            $term->update(['active' => true]);
        }
    }

    public function destroyTerm(Project $project, string $kind, int $id)
    {
        $this->need($project, 'project.settings');
        $term = $project->{$this->kinds()[$kind][0]}()->findOrFail($id);
        $inUse = match ($kind) {
            'statuses' => $term->is_default || $term->feedback()->withTrashed()->exists(),
            'boards' => $project->boards()->count() < 2 || $term->feedback()->withTrashed()->exists(),
            'columns' => $term->items()->withTrashed()->exists(),
            default => false,
        };
        if ($inUse) {
            return back()->withErrors(['term' => __('Der Eintrag wird noch verwendet und kann nicht gelöscht werden.')]);
        }
        Audit::log($kind.'.deleted', $project, $term->name);
        $term->delete();

        return back()->with('status', __('Gelöscht.'));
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
            Notifier::memberAdded($project, $user);
        }

        return back()->with('status', __('Mitglied gespeichert.'));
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
