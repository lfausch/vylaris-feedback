<?php

namespace App\Services;

use App\Models\ChangelogEntry;
use App\Models\Comment;
use App\Models\Feedback;
use App\Models\Project;
use App\Models\User;
use App\Support\Access;
use App\Support\Markdown;
use App\Support\Visibility;
use Illuminate\Support\Collection;

/** Suche ohne externe Suchmaschine; prüft Rechte pro Projekt. */
class Search
{
    public static function terms(string $query): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($query), -1, PREG_SPLIT_NO_EMPTY);

        return array_slice(array_values(array_unique(array_filter($words, fn ($w) => mb_strlen($w) > 1))), 0, 6);
    }

    private static function match($query, array $columns, array $terms): void
    {
        foreach ($terms as $term) {
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
            $query->where(function ($q) use ($columns, $like) {
                foreach ($columns as $column) {
                    $q->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '!'", [$like]);
                }
            });
        }
    }

    private static function score(array $terms, string $title, string $body = ''): int
    {
        $score = 0;
        foreach ($terms as $term) {
            $score += substr_count(mb_strtolower($title), $term) * 10 + min(5, substr_count(mb_strtolower($body), $term));
        }

        return $score;
    }

    public static function run(?User $user, string $query, ?Project $only = null, ?string $type = null): Collection
    {
        $terms = self::terms($query);
        if (! $terms) {
            return collect();
        }
        $projects = Access::visibleProjects($user)->when($only, fn ($q) => $q->whereKey($only->id))->limit(200)->get();
        $results = collect();
        $add = function (string $kind, Project $project, string $title, string $body, string $url) use (&$results, $terms) {
            $results->push(['type' => $kind, 'project' => $project->name, 'title' => $title, 'excerpt' => Markdown::excerpt($body, 140), 'url' => $url, 'score' => self::score($terms, $title, $body)]);
        };
        $wants = fn (string $kind) => ! $type || $type === $kind;

        foreach ($projects as $project) {
            if ($wants('project')) {
                $haystack = mb_strtolower($project->name.' '.$project->description);
                if (collect($terms)->every(fn ($t) => str_contains($haystack, $t))) {
                    $add('project', $project, $project->name, (string) $project->description, route('portal.board', $project));
                }
            }
            if ($wants('feedback')) {
                $q = Visibility::feedback($project, $user)->whereNull('merged_into_id');
                self::match($q, ['title', 'body'], $terms);
                foreach ($q->orderByDesc('votes_count')->limit(30)->get() as $f) {
                    $add('feedback', $project, $f->title, $f->body, route('portal.feedback.show', [$project, $f->number]));
                }
            }
            if ($wants('comment')) {
                $q = Comment::whereNull('hidden_at')->whereIn('feedback_id', Visibility::feedback($project, $user)->select('feedback.id'))->with('feedback');
                if (! Access::can($user, $project, 'internal.view')) {
                    $q->where('is_internal', false);
                }
                self::match($q, ['body'], $terms);
                foreach ($q->latest()->limit(20)->get() as $c) {
                    $add('comment', $project, $c->feedback->title, $c->body, route('portal.feedback.show', [$project, $c->feedback->number]).'#comment-'.$c->id);
                }
            }
            if ($wants('roadmap')) {
                $q = Visibility::roadmap($project, $user)->getQuery();
                self::match($q, ['title', "COALESCE(description, '')"], $terms);
                foreach ($q->limit(20)->get() as $item) {
                    $add('roadmap', $project, $item->title, (string) $item->description, route('portal.roadmap', $project).'#item-'.$item->id);
                }
            }
            if ($wants('changelog')) {
                $q = ChangelogEntry::where('project_id', $project->id)->live();
                self::match($q, ['title', 'body'], $terms);
                foreach ($q->latest('published_at')->limit(20)->get() as $e) {
                    $add('changelog', $project, $e->title, $e->body, route('portal.changelog.show', [$project, $e->id]));
                }
            }
        }

        return $results->sortByDesc('score')->values()->take(100);
    }

    /** Ähnliche Beiträge für die Duplikatwarnung. */
    public static function similar(Project $project, ?User $user, string $title): Collection
    {
        $terms = array_filter(self::terms($title), fn ($w) => mb_strlen($w) > 3);
        if (! $terms) {
            return collect();
        }
        $q = Visibility::feedback($project, $user)->whereNull('merged_into_id')->with('status')->where(function ($q) use ($terms) {
            foreach ($terms as $term) {
                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($term, 0, max(4, mb_strlen($term) - 2))).'%';
                $q->orWhereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$like]);
            }
        });

        return $q->limit(60)->get()->sortByDesc(function (Feedback $f) use ($title, $terms) {
            similar_text(mb_strtolower($title), mb_strtolower($f->title), $percent);

            return $percent + self::score($terms, $f->title) * 3;
        })->take(5)->values();
    }
}
