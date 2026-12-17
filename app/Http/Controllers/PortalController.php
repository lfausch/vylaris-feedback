<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\ChangelogEntry;
use App\Models\Comment;
use App\Models\Feedback;
use App\Models\Project;
use App\Models\Report;
use App\Models\Subscription;
use App\Services\Comments;
use App\Services\FeedbackService;
use App\Services\Notifier;
use App\Services\Search;
use App\Services\Uploads;
use App\Services\Votes;
use App\Support\Access;
use App\Support\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PortalController extends Controller
{
    public function home(Request $request)
    {
        $projects = Access::visibleProjects($request->user())->with('organization')->withCount(['feedback' => fn ($q) => $q->where('approved', true)->whereNull('archived_at')])->orderBy('name')->get();

        return view('portal.home', ['projects' => $projects]);
    }

    private function find(Project $project, int $number): Feedback
    {
        return Visibility::feedback($project, auth()->user())->where('number', $number)->firstOrFail()->setRelation('project', $project);
    }

    private function boards(Project $project)
    {
        return $project->boards()->when(! Access::role(auth()->user(), $project), fn ($q) => $q->where('visibility', 'public'))->get();
    }

    private function hash(Request $request, Project $project): ?string
    {
        return ! $request->user() && $project->setting('anonymous_voting') ? Votes::anonymousHash($request->ip(), (string) $request->userAgent()) : null;
    }

    public function board(Request $request, Project $project)
    {
        $user = $request->user();
        $sort = in_array($request->query('sort'), ['new', 'top', 'updated'], true) ? $request->query('sort') : 'top';
        $query = Visibility::feedback($project, $user)->whereNull('merged_into_id')->whereNull('archived_at')->with('status', 'category', 'board', 'user');
        foreach (['status' => 'status_id', 'category' => 'category_id', 'board' => 'board_id'] as $param => $column) {
            if ($request->integer($param)) {
                $query->where($column, $request->integer($param));
            }
        }
        if (in_array($request->query('type'), Feedback::TYPES, true)) {
            $query->where('type', $request->query('type'));
        }
        foreach (Search::terms((string) $request->query('q')) as $term) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$term}%")->orWhere('body', 'like', "%{$term}%"));
        }
        match ($sort) {
            'new' => $query->orderByDesc('created_at'),
            'updated' => $query->orderByDesc('last_activity_at'),
            default => $query->orderByDesc('votes_count')->orderByDesc('created_at'),
        };
        $items = $query->orderByDesc('id')->paginate(20)->withQueryString();
        $hash = $this->hash($request, $project);
        $voted = $user || $hash ? \App\Models\FeedbackVote::whereIn('feedback_id', $items->pluck('id'))->where($user ? ['user_id' => $user->id] : ['voter_hash' => $hash])->pluck('feedback_id')->flip() : collect();

        return view('portal.board', compact('project', 'items', 'voted', 'sort') + [
            'statuses' => $project->statuses()->where('active', true)->get(),
            'categories' => $project->categories()->get(),
            'boards' => $this->boards($project),
        ]);
    }

    private function canSubmit(Project $project): bool
    {
        $user = auth()->user();

        return $user ? Access::can($user, $project, 'feedback.create') : (bool) $project->setting('guest_feedback');
    }

    public function create(Request $request, Project $project)
    {
        if (! $this->canSubmit($project)) {
            abort_if($request->user(), 403);

            return redirect()->guest(route('login'));
        }

        return view('portal.create', ['project' => $project, 'boards' => $this->boards($project), 'categories' => $project->categories()->get(), 'extensions' => Uploads::extensions()]);
    }

    public function store(Request $request, Project $project)
    {
        abort_unless($this->canSubmit($project), 403);
        $data = $request->validate([
            'title' => 'required|string|min:4|max:160',
            'body' => 'required|string|min:10|max:10000',
            'type' => ['required', Rule::in(Feedback::TYPES)],
            'board_id' => ['required', Rule::in($this->boards($project)->pluck('id'))],
            'category_id' => ['nullable', Rule::in($project->categories()->pluck('id'))],
            'website' => 'prohibited', // Honeypot
            'attachments' => 'nullable|array',
            'attachments.*' => 'file',
        ]);
        // Anhänge nur für angemeldete Personen.
        $files = $project->setting('attachments_enabled') && $request->user() ? $request->file('attachments', []) : [];
        $feedback = FeedbackService::create($project, $request->user(), $data, $files);

        if (! $feedback->approved) {
            return redirect()->route('portal.board', $project)->with('clear_draft', 'new:'.$project->id)->with('status', __('Danke! Dein Beitrag wird vor der Veröffentlichung geprüft.'));
        }

        return redirect()->route('portal.feedback.show', [$project, $feedback->number])->with('clear_draft', 'new:'.$project->id)->with('status', __('Danke für dein Feedback!'));
    }

    public function similar(Request $request, Project $project)
    {
        return response()->json(Search::similar($project, $request->user(), mb_substr((string) $request->query('q'), 0, 160))->map(fn (Feedback $f) => [
            'title' => $f->title, 'votes' => $f->votes_count, 'status' => $f->status->name, 'url' => route('portal.feedback.show', [$project, $f->number]),
        ]));
    }

    public function show(Request $request, Project $project, int $number)
    {
        $user = $request->user();
        $feedback = $this->find($project, $number);
        if ($feedback->merged_into_id && ($target = Feedback::find($feedback->merged_into_id))) {
            return redirect()->route('portal.feedback.show', [$project, $target->number]);
        }
        $internal = Access::can($user, $project, 'internal.view');
        $moderate = Access::can($user, $project, 'comments.moderate');
        $comments = $feedback->comments()->withTrashed()->with('user')
            ->when(! $internal, fn ($q) => $q->where('is_internal', false))
            ->orderBy('created_at')->orderBy('id')->get()
            ->filter(fn (Comment $c) => $moderate || ! $c->hidden_at || $c->user_id === $user?->id);
        $hash = $this->hash($request, $project);

        return view('portal.show', [
            'project' => $project,
            'feedback' => $feedback->load('status', 'category', 'board', 'user', 'attachments', 'tags'),
            'threads' => $comments->whereNull('parent_id'),
            'replies' => $comments->whereNotNull('parent_id')->groupBy('parent_id'),
            'voted' => Votes::has($feedback, $user, $hash),
            'subscribed' => $user && Subscription::where(['feedback_id' => $feedback->id, 'user_id' => $user->id])->exists(),
            'history' => $feedback->history()->with('user')->when(! $internal, fn ($q) => $q->where('public', true))->get(),
            'roadmap' => Visibility::roadmap($project, $user)->whereHas('feedback', fn ($q) => $q->whereKey($feedback->id))->with('column')->get(),
            'changelog' => $feedback->changelogEntries()->live()->get(),
            'internal' => $internal,
            'moderate' => $moderate,
        ]);
    }

    public function vote(Request $request, Project $project, int $number)
    {
        abort_unless($project->setting('voting_enabled'), 403);
        $feedback = $this->find($project, $number);
        abort_if($feedback->archived_at || ($project->setting('voting_closed_locked') && $feedback->status->is_closed), 403, __('Die Abstimmung ist geschlossen.'));
        $user = $request->user();
        $hash = $this->hash($request, $project);
        if ($user) {
            abort_unless(Access::can($user, $project, 'votes.cast'), 403);
        } elseif (! $hash) {
            if ($request->expectsJson()) {
                return response()->json(['login' => route('login')], 401);
            }

            return redirect()->guest(route('login'));
        }
        $voted = Votes::toggle($feedback, $user, $hash);

        return $request->expectsJson() ? response()->json(['voted' => $voted, 'count' => $feedback->fresh()->votes_count]) : back();
    }

    public function subscribe(Request $request, Project $project, int $number)
    {
        $feedback = $this->find($project, $number);
        $existing = Subscription::where(['feedback_id' => $feedback->id, 'user_id' => $request->user()->id])->first();
        $existing ? $existing->delete() : FeedbackService::subscribe($feedback, $request->user());

        return back();
    }

    public function follow(Request $request, Project $project)
    {
        $where = ['project_id' => $project->id, 'feedback_id' => null, 'user_id' => $request->user()->id];
        $existing = Subscription::where($where)->first();
        $existing ? $existing->delete() : Subscription::create($where);

        return back()->with('status', $existing ? __('Du folgst diesem Projekt nicht mehr.') : __('Du folgst diesem Projekt.'));
    }

    public function comment(Request $request, Project $project, int $number)
    {
        abort_unless($project->setting('comments_enabled') && Access::can($request->user(), $project, 'comments.create'), 403);
        $feedback = $this->find($project, $number);
        $data = $request->validate(['body' => 'required|string|min:2|max:5000', 'parent_id' => 'nullable|integer', 'internal' => 'nullable|boolean']);
        $comment = Comments::create($feedback, $request->user(), $data['body'], $data['parent_id'] ?? null, $request->boolean('internal'));

        return redirect()->to(route('portal.feedback.show', [$project, $number]).'#comment-'.$comment->id)->with('clear_draft', 'comment:'.$feedback->id);
    }

    /** Kommentar nur, wenn er zu einem sichtbaren Beitrag dieses Projekts gehört. */
    private function findComment(Project $project, int $id): Comment
    {
        $comment = Comment::whereIn('feedback_id', Visibility::feedback($project, auth()->user())->select('feedback.id'))->findOrFail($id);
        abort_if($comment->is_internal && ! Access::can(auth()->user(), $project, 'internal.view'), 404);

        return $comment;
    }

    public function updateComment(Request $request, Project $project, int $comment)
    {
        $comment = $this->findComment($project, $comment);
        abort_unless($comment->user_id === $request->user()->id, 403);
        Comments::update($comment, $request->validate(['body' => 'required|string|min:2|max:5000'])['body']);

        return back();
    }

    public function destroyComment(Request $request, Project $project, int $comment)
    {
        $comment = $this->findComment($project, $comment);
        abort_unless($comment->user_id === $request->user()->id || Access::can($request->user(), $project, 'comments.moderate'), 403);
        $comment->delete();
        FeedbackService::recount($comment->feedback);

        return back()->with('status', __('Kommentar gelöscht.'));
    }

    public function report(Request $request, Project $project, int $number)
    {
        $feedback = $this->find($project, $number);
        $data = $request->validate(['reason' => 'required|string|max:500', 'comment_id' => 'nullable|integer']);
        $commentId = ! empty($data['comment_id']) ? $this->findComment($project, (int) $data['comment_id'])->id : null;
        Report::create(['project_id' => $project->id, 'feedback_id' => $feedback->id, 'comment_id' => $commentId, 'user_id' => $request->user()->id, 'reason' => $data['reason']]);
        $team = \App\Models\User::whereIn('id', $project->members()->whereIn('role', ['admin', 'moderator'])->pluck('user_id'))->get();
        foreach ($team as $member) {
            if ($member->wants('moderation', 'app') || $member->wants('moderation', 'mail')) {
                $member->notify(new \App\Notifications\ProjectNotification('moderation', $project->name, __('Ein Inhalt wurde gemeldet'), route('admin.moderation', $project)));
            }
        }

        return back()->with('status', __('Danke, wir prüfen die Meldung.'));
    }

    public function roadmap(Request $request, Project $project)
    {
        $mode = in_array($request->query('view'), ['kanban', 'list', 'timeline'], true) ? $request->query('view') : 'kanban';
        $items = Visibility::roadmap($project, $request->user())->with(['column', 'assignee', 'feedback' => fn ($q) => $q->where('approved', true)->whereHas('board', fn ($b) => $b->where('visibility', 'public'))])->orderBy('position')->orderBy('id')->get();

        return view('portal.roadmap', ['project' => $project, 'columns' => $project->roadmapColumns()->get(), 'items' => $items, 'mode' => $mode]);
    }

    public function changelog(Request $request, Project $project)
    {
        $entries = $project->changelogEntries()->live()->with('attachments')
            ->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
            ->orderByDesc('published_at')->paginate(10)->withQueryString();
        $following = $request->user() && Subscription::where(['project_id' => $project->id, 'user_id' => $request->user()->id])->whereNull('feedback_id')->exists();

        return view('portal.changelog', compact('project', 'entries', 'following'));
    }

    public function changelogShow(Request $request, Project $project, int $entry)
    {
        $entry = $project->changelogEntries()->live()->findOrFail($entry);
        $visible = Visibility::feedback($project, $request->user())->select('feedback.id');

        return view('portal.changelog-show', [
            'project' => $project, 'entry' => $entry,
            'feedback' => $entry->feedback()->whereIn('feedback.id', $visible)->get(),
            'roadmap' => $entry->roadmapItems()->where('visibility', 'public')->get(),
        ]);
    }

    public function rss(Project $project)
    {
        $entries = $project->changelogEntries()->live()->orderByDesc('published_at')->limit(30)->get();

        return response()->view('portal.rss', compact('project', 'entries'))->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public function attachment(Request $request, Project $project, int $attachment)
    {
        $file = $project->attachments()->findOrFail($attachment);
        if ($file->feedback_id) {
            abort_unless(Visibility::feedback($project, $request->user())->whereKey($file->feedback_id)->exists(), 404);
        } else {
            $live = ChangelogEntry::whereKey($file->changelog_entry_id)->live()->exists();
            abort_unless($live || Access::can($request->user(), $project, 'changelog.publish'), 404);
        }
        abort_unless(Storage::disk('local')->exists($file->path), 404);
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Content-Type' => $file->mime];

        return $file->isImage()
            ? Storage::disk('local')->response($file->path, $file->name, $headers)
            : Storage::disk('local')->download($file->path, $file->name, $headers);
    }

    public function media(string $path)
    {
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'public, max-age=604800', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function search(Request $request)
    {
        $q = mb_substr((string) $request->query('q'), 0, 100);
        $project = $request->query('project') ? Access::visibleProjects($request->user())->where('slug', $request->query('project'))->first() : null;
        $type = in_array($request->query('type'), ['feedback', 'comment', 'roadmap', 'changelog', 'project'], true) ? $request->query('type') : null;

        return view('portal.search', [
            'q' => $q, 'type' => $type, 'selected' => $project,
            'results' => Search::run($request->user(), $q, $project, $type),
            'projects' => Access::visibleProjects($request->user())->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }
}
