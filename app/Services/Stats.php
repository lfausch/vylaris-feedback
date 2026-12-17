<?php

namespace App\Services;

use App\Models\ChangelogEntry;
use App\Models\Comment;
use App\Models\Feedback;
use App\Models\FeedbackVote;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class Stats
{
    /** @param int[] $projectIds */
    public static function collect(array $projectIds, int $days = 30, ?int $categoryId = null, ?int $statusId = null): array
    {
        $since = Carbon::now()->subDays($days - 1)->startOfDay();
        $base = fn () => Feedback::whereIn('project_id', $projectIds)->whereNull('merged_into_id')
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($statusId, fn ($q) => $q->where('status_id', $statusId));
        $ids = $base()->select('feedback.id');
        $votes = fn () => FeedbackVote::whereIn('feedback_id', $ids)->where('created_at', '>=', $since);
        $comments = fn () => Comment::whereIn('feedback_id', $ids)->where('is_internal', false)->where('created_at', '>=', $since);

        $new = $base()->where('created_at', '>=', $since)->get(['created_at', 'user_id']);
        $buckets = $days > 92 ? 'Y-m' : 'd.m.';
        $series = collect();
        for ($d = $since->copy(); $d->lte(now()); $d->addDay()) {
            $series->put($d->format($buckets), 0);
        }
        foreach ($new as $row) {
            $key = $row->created_at->format($buckets);
            $series->put($key, $series->get($key, 0) + 1);
        }
        $done = $base()->whereNotNull('completed_at')->where('completed_at', '>=', $since)->get(['created_at', 'completed_at']);
        $avg = $done->isEmpty() ? null : round($done->avg(fn ($f) => $f->created_at->diffInHours($f->completed_at)) / 24, 1);
        $active = $new->pluck('user_id')->merge($votes()->pluck('user_id'))->merge($comments()->pluck('user_id'))->filter()->unique()->count();

        $group = fn (string $relation) => $base()->with($relation)->get()->groupBy(fn ($f) => $f->{$relation}?->name ?? __('Ohne'))
            ->map(fn (Collection $g) => ['count' => $g->count(), 'color' => $g->first()->{$relation}?->color ?? '#64748b'])->sortByDesc('count');

        return [
            'total' => $base()->count(),
            'new' => $new->count(),
            'votes' => $votes()->count(),
            'comments' => $comments()->count(),
            'active_users' => $active,
            'done' => $done->count(),
            'avg_days' => $avg,
            'releases' => ChangelogEntry::whereIn('project_id', $projectIds)->live()->where('published_at', '>=', $since)->count(),
            'series' => $series,
            'top' => $base()->whereNull('archived_at')->with('project', 'status')->orderByDesc('votes_count')->limit(8)->get(),
            'categories' => $group('category'),
            'statuses' => $group('status'),
        ];
    }
}
