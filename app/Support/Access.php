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
    public const ROLES = ['admin', 'manager', 'moderator', 'developer', 'member', 'reader'];

    /** Rollen, die zum Projektteam gehören. */
    public const TEAM = ['admin', 'manager', 'moderator', 'developer'];

    public const PERMISSIONS = [
        'feedback.create', 'comments.create', 'votes.cast', 'internal.view', 'feedback.edit', 'feedback.moderate',
        'feedback.delete', 'votes.manage', 'comments.moderate', 'roadmap.edit', 'changelog.publish',
        'project.settings', 'members.manage', 'integrations.manage', 'stats.view', 'surveys.manage',
    ];

    public static function roleLabels(): array
    {
        return [
            'admin' => __('Projektadministrator'), 'manager' => __('Projektmanager'), 'moderator' => __('Moderator'),
            'developer' => __('Entwickler'), 'member' => __('Community-Mitglied'), 'reader' => __('Leser'),
        ];
    }

    public static function permissionLabels(): array
    {
        return [
            'feedback.create' => __('Feedback erstellen'), 'comments.create' => __('Kommentieren'), 'votes.cast' => __('Abstimmen'),
            'internal.view' => __('Interne Inhalte sehen'), 'feedback.edit' => __('Feedback bearbeiten'), 'feedback.moderate' => __('Feedback moderieren'),
            'feedback.delete' => __('Feedback löschen'), 'votes.manage' => __('Stimmen verwalten'), 'comments.moderate' => __('Kommentare moderieren'),
            'roadmap.edit' => __('Roadmap bearbeiten'), 'changelog.publish' => __('Changelog veröffentlichen'), 'project.settings' => __('Projekteinstellungen bearbeiten'),
            'members.manage' => __('Mitglieder verwalten'), 'integrations.manage' => __('Integrationen und Webhooks'), 'stats.view' => __('Statistiken ansehen'), 'surveys.manage' => __('Umfragen verwalten'),
        ];
    }

    public static function defaults(string $role): array
    {
        $community = ['feedback.create', 'comments.create', 'votes.cast'];
        $developer = [...$community, 'internal.view', 'feedback.edit', 'stats.view', 'roadmap.edit'];
        $moderator = [...$community, 'internal.view', 'feedback.edit', 'feedback.moderate', 'comments.moderate', 'stats.view'];
        $manager = [...$moderator, 'feedback.delete', 'roadmap.edit', 'changelog.publish', 'votes.manage', 'surveys.manage'];

        return match ($role) {
            'admin' => self::PERMISSIONS,
            'manager' => $manager,
            'moderator' => $moderator,
            'developer' => $developer,
            'member' => $community,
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

    public static function view(?User $user, Project $project): bool
    {
        if ($project->isPublic() && (! $project->setting('login_required_to_view') || $user)) {
            return true;
        }

        return self::role($user, $project) !== null;
    }

    public static function can(?User $user, Project $project, string $permission): bool
    {
        if (! $user || $user->blocked_at || ! self::view($user, $project)) {
            return false;
        }
        $role = self::role($user, $project) ?? 'member';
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

    /** Alle Projekte, die der Benutzer sehen darf. */
    public static function visibleProjects(?User $user): Builder
    {
        $query = Project::query();
        if ($user?->is_superadmin) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where(function (Builder $public) use ($user) {
                $public->where('visibility', 'public');
                if (! $user) {
                    $public->where(fn ($s) => $s->whereNull('settings->login_required_to_view')->orWhere('settings->login_required_to_view', false));
                }
            });
            if ($user) {
                $q->orWhereIn('id', $user->projectMemberships()->select('project_id'))
                    ->orWhereIn('organization_id', $user->organizationMemberships()->where('role', 'admin')->select('organization_id'));
            }
        });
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
