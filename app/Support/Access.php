<?php

namespace App\Support;

use App\Models\OrganizationMember;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Einzige Stelle, an der über Zugriffe auf Projekte entschieden wird. */
class Access
{
    public const ROLES = ['admin', 'manager', 'viewer'];

    /** Rollen, die zum Projektteam gehören. */
    public const TEAM = self::ROLES;

    public const PERMISSIONS = ['surveys.results', 'surveys.manage', 'project.settings', 'members.manage', 'integrations.manage'];

    public static function roleLabels(): array
    {
        return ['admin' => __('Projektadministrator'), 'manager' => __('Projektmanager'), 'viewer' => __('Auswertung ansehen')];
    }

    public static function permissionLabels(): array
    {
        return [
            'surveys.results' => __('Auswertungen ansehen und exportieren'), 'surveys.manage' => __('Umfragen verwalten'),
            'project.settings' => __('Projekteinstellungen bearbeiten'), 'members.manage' => __('Mitglieder verwalten'), 'integrations.manage' => __('API-Schlüssel und Webhooks'),
        ];
    }

    public static function defaults(string $role): array
    {
        return match ($role) {
            'admin' => self::PERMISSIONS,
            'manager' => ['surveys.results', 'surveys.manage'],
            'viewer' => ['surveys.results'],
            default => [],
        };
    }

    public static function isOrgAdmin(?User $user, int $organizationId): bool
    {
        if (! $user) {
            return false;
        }

        return $user->is_superadmin || OrganizationMember::where(['organization_id' => $organizationId, 'user_id' => $user->id, 'role' => 'admin'])->exists();
    }

    /** Ausdrückliche Rolle im Projekt, null für Aussenstehende. */
    public static function role(?User $user, Project $project): ?string
    {
        if (! $user || $user->blocked_at) {
            return null;
        }
        if (self::isOrgAdmin($user, $project->organization_id)) {
            return 'admin';
        }

        return ProjectMember::where(['project_id' => $project->id, 'user_id' => $user->id])->value('role');
    }

    public static function can(?User $user, Project $project, string $permission): bool
    {
        if (! $role = self::role($user, $project)) {
            return false;
        }
        if ($role === 'admin') {
            return true;
        }
        $override = RolePermission::where(['project_id' => $project->id, 'role' => $role, 'permission' => $permission])->first();

        return $override ? $override->allowed : in_array($permission, self::defaults($role), true);
    }

    /** Darf den Verwaltungsbereich des Projekts betreten. */
    public static function manages(?User $user, Project $project): bool
    {
        return in_array(self::role($user, $project), self::TEAM, true);
    }

    public static function manageableProjects(User $user): Builder
    {
        $query = Project::query();
        if ($user->is_superadmin) {
            return $query;
        }

        return $query->where(fn ($q) => $q
            ->whereIn('id', $user->projectMemberships()->whereIn('role', self::TEAM)->select('project_id'))
            ->orWhereIn('organization_id', $user->organizationMemberships()->where('role', 'admin')->select('organization_id')));
    }
}
