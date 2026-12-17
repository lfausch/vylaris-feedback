<?php

namespace App\Http\Controllers\Admin;

use App\Models\Comment;
use App\Models\Feedback;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use App\Services\Audit;
use App\Services\FeedbackService;
use App\Services\GitHub;
use App\Services\Search;
use App\Services\Webhooks;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class FeedbackController extends AdminController
{
    private function find(Project $project, int $number, bool $trashed = false): Feedback
    {
        return $project->feedback()->when($trashed, fn ($q) => $q->withTrashed())->where('number', $number)->firstOrFail()->setRelation('project', $project);
    }

    private function team(Project $project)
    {
        return User::whereIn('id', $project->members()->whereIn('role', Access::TEAM)->select('user_id'))
            ->orWhereIn('id', $project->organization->members()->where('role', 'admin')->select('user_id'))->orderBy('name')->get();
    }

    public function index(Request $request, Project $project)
    {
        $this->need($project, 'internal.view');
        $query = $project->feedback()->with('status', 'category', 'board', 'assignee');
        $state = $request->query('state', 'open');
        match ($state) {
            'archived' => $query->whereNotNull('archived_at'),
            'deleted' => $query->onlyTrashed(),
            'all' => $query,
            default => $query->whereNull('archived_at'),
        };
        foreach (['status' => 'status_id', 'category' => 'category_id', 'board' => 'board_id', 'assignee' => 'assignee_id'] as $param => $column) {
            if ($request->integer($param)) {
                $query->where($column, $request->integer($param));
            }
        }
        if ($request->query('priority')) {
            $query->where('priority', $request->query('priority'));
        }
        foreach (Search::terms((string) $request->query('q')) as $term) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$term}%")->orWhere('body', 'like', "%{$term}%"));
        }
        match ($request->query('sort')) {
            'votes' => $query->orderByDesc('votes_count'),
            'updated' => $query->orderByDesc('last_activity_at'),
            default => $query->orderByDesc('created_at'),
        };

        return view('admin.feedback.index', [
            'project' => $project, 'items' => $query->orderByDesc('id')->paginate(30)->withQueryString(), 'state' => $state,
            'statuses' => $project->statuses, 'categories' => $project->categories, 'boards' => $project->boards, 'team' => $this->team($project),
        ]);
    }

    public function show(Project $project, int $number)
    {
        $this->need($project, 'internal.view');
        $feedback = $this->find($project, $number, true)->load('status', 'category', 'board', 'user', 'tags', 'attachments', 'mergedInto', 'roadmapItems');

        return view('admin.feedback.show', [
            'project' => $project, 'feedback' => $feedback, 'history' => $feedback->history()->with('user')->get(),
            'comments' => $feedback->comments()->withTrashed()->with('user', 'revisions.user')->orderBy('created_at')->get(),
            'voters' => Access::can(auth()->user(), $project, 'votes.manage') ? $feedback->votes()->with('user')->latest()->limit(100)->get() : null,
            'statuses' => $project->statuses, 'categories' => $project->categories, 'boards' => $project->boards, 'team' => $this->team($project),
            'targets' => $project->feedback()->whereNull('merged_into_id')->whereKeyNot($feedback->id)->orderByDesc('votes_count')->limit(300)->get(['number', 'title']),
            'github' => $project->integration('github'),
        ]);
    }

    public function update(Request $request, Project $project, int $number)
    {
        $this->need($project, 'feedback.edit');
        $feedback = $this->find($project, $number)->load('status', 'category', 'board', 'assignee', 'tags');
        $data = $request->validate([
            'title' => 'required|string|min:4|max:160', 'body' => 'required|string|max:10000',
            'type' => ['required', Rule::in(Feedback::TYPES)],
            'board_id' => ['required', Rule::in($project->boards->pluck('id'))],
            'category_id' => ['nullable', Rule::in($project->categories->pluck('id'))],
            'status_id' => ['required', Rule::in($project->statuses->pluck('id'))],
            'priority' => ['nullable', Rule::in(Feedback::PRIORITIES)],
            'assignee_id' => ['nullable', Rule::in($this->team($project)->pluck('id'))],
            'tags' => 'nullable|string|max:300', 'reason' => 'nullable|string|max:500',
            'github_url' => ['nullable', 'string', 'max:255', fn ($a, $v, $fail) => GitHub::validUrl($v) ?: $fail(__('Bitte eine GitHub-Issue- oder Pull-Request-Adresse angeben.'))],
        ]);
        $old = $feedback->only('title', 'body', 'type', 'board_id', 'category_id', 'priority', 'assignee_id', 'github_url');
        $feedback->update(collect($data)->except('tags', 'reason', 'status_id')->all());
        foreach ($old as $field => $value) {
            if ((string) $value !== (string) $feedback->{$field}) {
                FeedbackService::history($feedback, $field, Str::limit((string) $value, 500), Str::limit((string) $feedback->{$field}, 500), null, in_array($field, ['title', 'body'], true));
            }
        }
        $names = collect(explode(',', (string) ($data['tags'] ?? '')))->map(fn ($t) => Str::limit(trim($t), 40, ''))->filter()->unique()->take(10);
        $feedback->tags()->sync($names->map(fn ($n) => Tag::firstOrCreate(['project_id' => $project->id, 'name' => $n])->id));
        FeedbackService::changeStatus($feedback, $project->statuses->firstWhere('id', (int) $data['status_id']), $data['reason'] ?? null);
        if ($feedback->approved && $feedback->wasChanged()) {
            Webhooks::dispatch($project, 'feedback.updated', Webhooks::feedback($feedback->fresh()->setRelation('project', $project)));
        }
        Audit::log('feedback.updated', $project, '#'.$number);

        return back()->with('status', __('Gespeichert.'));
    }

    /** Status, Kategorie oder Archiv für mehrere Beiträge gleichzeitig. */
    public function bulk(Request $request, Project $project)
    {
        $data = $request->validate([
            'numbers' => 'required|array|max:100', 'numbers.*' => 'integer',
            'status_id' => ['nullable', Rule::in($project->statuses->pluck('id'))],
            'category_id' => ['nullable', Rule::in($project->categories->pluck('id'))],
            'archive' => 'nullable|boolean',
        ]);
        $status = empty($data['status_id']) ? null : $project->statuses->firstWhere('id', (int) $data['status_id']);
        $category = $data['category_id'] ?? null;
        $archive = (bool) ($data['archive'] ?? false);
        // Rechte vor der ersten Änderung prüfen.
        if ($status || $category) {
            $this->need($project, 'feedback.edit');
        }
        if ($archive) {
            $this->need($project, 'feedback.moderate');
        }
        if (! $status && ! $category && ! $archive) {
            return back()->withErrors(['numbers' => __('Wähle zuerst, was geändert werden soll.')]);
        }

        $items = $project->feedback()->with('status', 'category', 'board')->whereIn('number', $data['numbers'])->get();
        foreach ($items as $feedback) {
            $feedback->setRelation('project', $project);
            if ($category && (int) $feedback->category_id !== (int) $category) {
                FeedbackService::history($feedback, 'category_id', (string) $feedback->category_id, (string) $category);
                $feedback->update(['category_id' => $category]);
                if ($feedback->approved) {
                    Webhooks::dispatch($project, 'feedback.updated', Webhooks::feedback($feedback->fresh()->setRelation('project', $project)));
                }
            }
            if ($status) {
                FeedbackService::changeStatus($feedback, $status, null);
            }
            if ($archive && ! $feedback->archived_at) {
                $feedback->update(['archived_at' => now()]);
                FeedbackService::history($feedback, 'archived', null, '1');
            }
        }
        Audit::log('feedback.bulk', $project, $items->map(fn ($f) => '#'.$f->number)->implode(', '));

        return back()->with('status', trans_choice(':count Beitrag geändert.|:count Beiträge geändert.', $items->count(), ['count' => $items->count()]));
    }

    public function action(Request $request, Project $project, int $number, string $action)
    {
        $feedback = $this->find($project, $number, $action === 'restore');
        switch ($action) {
            case 'approve':
                $this->need($project, 'feedback.moderate');
                FeedbackService::approve($feedback);
                break;
            case 'archive':
                $this->need($project, 'feedback.moderate');
                $feedback->update(['archived_at' => $feedback->archived_at ? null : now()]);
                FeedbackService::history($feedback, 'archived', null, $feedback->archived_at ? '1' : '0');
                break;
            case 'merge':
                $this->need($project, 'feedback.moderate');
                $target = $this->find($project, (int) $request->validate(['target' => 'required|integer'])['target']);
                FeedbackService::merge($feedback, $target);
                Audit::log('feedback.merged', $project, '#'.$number, ['target' => $target->number]);

                return redirect()->route('admin.feedback.show', [$project, $target->number])->with('status', __('Zusammengeführt.'));
            case 'github':
                $this->need($project, 'integrations.manage');
                $integration = $project->integration('github');
                abort_unless($integration && ! $feedback->github_url, 422);
                try {
                    GitHub::createIssue($integration, $feedback);
                } catch (Throwable $e) {
                    report($e);

                    return back()->withErrors(['github' => __('GitHub hat die Anfrage abgelehnt. Prüfe Repository und Token.')]);
                }
                break;
            case 'vote-remove':
                // Jede Korrektur braucht eine Begründung und wird protokolliert.
                $this->need($project, 'votes.manage');
                $data = $request->validate(['vote' => 'required|integer', 'reason' => 'required|string|min:3|max:500']);
                $feedback->votes()->findOrFail($data['vote'])->delete();
                FeedbackService::recount($feedback);
                FeedbackService::history($feedback, 'vote_removed', null, null, $data['reason']);
                Audit::log('vote.removed', $project, '#'.$number, ['reason' => $data['reason']]);
                break;
            case 'restore':
                $this->need($project, 'feedback.delete');
                $feedback->restore();
                break;
        }
        Audit::log('feedback.'.$action, $project, '#'.$number);

        return back()->with('status', __('Gespeichert.'));
    }

    public function destroy(Project $project, int $number)
    {
        $this->need($project, 'feedback.delete');
        $this->find($project, $number)->delete();
        Audit::log('feedback.deleted', $project, '#'.$number);

        return redirect()->route('admin.feedback', $project)->with('status', __('Beitrag gelöscht.'));
    }

    public function moderation(Project $project)
    {
        abort_unless(Access::can(auth()->user(), $project, 'feedback.moderate') || Access::can(auth()->user(), $project, 'comments.moderate'), 403);

        return view('admin.moderation', [
            'project' => $project,
            'pending' => $project->feedback()->where('approved', false)->with('user')->oldest()->get(),
            'reports' => $project->reports()->whereNull('resolved_at')->with('user', 'feedback', 'comment.user')->latest()->get(),
            'comments' => Comment::whereIn('feedback_id', $project->feedback()->select('id'))->with('user', 'feedback')->latest()->limit(30)->get(),
        ]);
    }

    public function resolveReport(Project $project, int $report)
    {
        $this->need($project, 'comments.moderate');
        $project->reports()->findOrFail($report)->update(['resolved_at' => now()]);

        return back()->with('status', __('Meldung erledigt.'));
    }

    public function toggleComment(Project $project, int $comment)
    {
        $this->need($project, 'comments.moderate');
        $comment = Comment::whereIn('feedback_id', $project->feedback()->withTrashed()->select('id'))->findOrFail($comment);
        $comment->update(['hidden_at' => $comment->hidden_at ? null : now()]);
        FeedbackService::recount($comment->feedback);
        Audit::log($comment->hidden_at ? 'comment.hidden' : 'comment.shown', $project, '#'.$comment->id);

        return back()->with('status', __('Gespeichert.'));
    }
}
