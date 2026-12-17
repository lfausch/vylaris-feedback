<?php

namespace App\Support;

use App\Models\Feedback;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Sichtbarkeitsregeln innerhalb eines Projekts. */
class Visibility
{
    /** Beiträge eines Projekts, die der Benutzer sehen darf. */
    public static function feedback(Project $project, ?User $user): Builder
    {
        $query = Feedback::query()->where('feedback.project_id', $project->id);
        if (Access::can($user, $project, 'internal.view')) {
            return $query;
        }
        $member = Access::role($user, $project) !== null;

        return $query
            ->whereHas('board', fn ($b) => $member ? $b : $b->where('visibility', 'public'))
            ->where(function ($q) use ($user) {
                $q->where('approved', true);
                if ($user) {
                    $q->orWhere('user_id', $user->id);
                }
            });
    }

    public static function canSee(Feedback $feedback, ?User $user): bool
    {
        return Access::view($user, $feedback->project) && self::feedback($feedback->project, $user)->whereKey($feedback->id)->exists();
    }

    public static function roadmap(Project $project, ?User $user): Builder|\Illuminate\Database\Eloquent\Relations\HasMany
    {
        $query = $project->roadmapItems();

        return Access::can($user, $project, 'internal.view') ? $query : $query->where('visibility', 'public');
    }
}
