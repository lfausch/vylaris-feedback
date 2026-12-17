<?php

namespace App\Http\Controllers;

use App\Models\Feedback;
use App\Models\Project;
use App\Models\User;
use App\Services\FeedbackService;
use App\Services\Login;
use App\Services\Search;
use App\Services\Votes;
use App\Support\Access;
use App\Support\Markdown;
use App\Support\Visibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Einbettbare Widgets (iframe). Ohne Cookies: Anmeldung per E-Mail-Code,
 * danach ein verschlüsselter, projektgebundener Bearer-Token.
 */
class EmbedController extends Controller
{
    public function script()
    {
        return response()->file(public_path('widget/widget.js'), ['Content-Type' => 'application/javascript; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600', 'Cross-Origin-Resource-Policy' => 'cross-origin']);
    }

    /** Widgets zeigen ausschliesslich, was anonyme Besucher sehen dürfen. */
    private function gate(Project $project): void
    {
        abort_unless($project->isPublic() && ! $project->setting('login_required_to_view'), 404);
        // Schreibzugriffe nur als JSON: fremde Seiten können das ohne CORS-Freigabe nicht senden.
        abort_unless(request()->isMethodSafe() || request()->isJson(), 415);
    }

    public function feedback(Request $request, Project $project)
    {
        $this->gate($project);

        return view('embed.feedback', [
            'project' => $project,
            'boards' => $project->boards()->where('visibility', 'public')->get(),
            'projects' => $this->siblings($project, $request),
        ]);
    }

    /** Projektwechsel nur zu ausdrücklich angeforderten, öffentlichen Projekten derselben Organisation. */
    private function siblings(Project $project, Request $request)
    {
        $slugs = array_slice(array_filter(explode(',', (string) $request->query('projects'))), 0, 20);

        return $slugs ? Project::where('organization_id', $project->organization_id)->where('visibility', 'public')->whereIn('slug', $slugs)->get()
            ->filter(fn ($p) => ! $p->setting('login_required_to_view'))->values() : collect();
    }

    public function roadmap(Project $project)
    {
        $this->gate($project);

        return view('embed.roadmap', ['project' => $project, 'columns' => $project->roadmapColumns()->with(['items' => fn ($q) => $q->where('visibility', 'public')->orderBy('position')])->get()]);
    }

    public function changelog(Project $project)
    {
        $this->gate($project);

        return view('embed.changelog', ['project' => $project, 'entries' => $project->changelogEntries()->live()->orderByDesc('published_at')->limit(8)->get()]);
    }

    private function user(Request $request, Project $project): ?User
    {
        if (! $token = $request->bearerToken()) {
            return null;
        }
        try {
            $data = json_decode(Crypt::decryptString($token), true);
        } catch (Throwable) {
            abort(401);
        }
        $user = User::find($data['u'] ?? 0);
        abort_unless($user && ! $user->blocked_at && ($data['p'] ?? null) === $project->id && ($data['e'] ?? 0) > time(), 401);

        return $user;
    }

    private function present(Feedback $f, bool $voted): array
    {
        return ['number' => $f->number, 'title' => $f->title, 'votes' => $f->votes_count, 'comments' => $f->comments_count,
            'status' => $f->status->name, 'color' => $f->status->color, 'voted' => $voted,
            'url' => route('portal.feedback.show', [$f->project, $f->number])];
    }

    public function items(Request $request, Project $project)
    {
        $this->gate($project);
        $user = $this->user($request, $project);
        $query = Visibility::feedback($project, null)->whereNull('merged_into_id')->whereNull('archived_at')->with('status');
        foreach (Search::terms((string) $request->query('q')) as $term) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$term}%")->orWhere('body', 'like', "%{$term}%"));
        }
        $items = $query->orderByDesc($request->query('sort') === 'new' ? 'created_at' : 'votes_count')->limit(30)->get();
        $voted = $user ? $user->id : null;
        $mine = $voted ? \App\Models\FeedbackVote::where('user_id', $voted)->whereIn('feedback_id', $items->pluck('id'))->pluck('feedback_id')->flip() : collect();

        return response()->json(['items' => $items->map(fn ($f) => $this->present($f->setRelation('project', $project), isset($mine[$f->id])))]);
    }

    public function show(Request $request, Project $project, int $number)
    {
        $this->gate($project);
        $user = $this->user($request, $project);
        $f = Visibility::feedback($project, null)->where('number', $number)->with('status')->firstOrFail()->setRelation('project', $project);
        $comments = $f->comments()->where('is_internal', false)->whereNull('hidden_at')->with('user')->orderBy('created_at')->limit(100)->get();

        return response()->json($this->present($f, $user && Votes::has($f, $user)) + [
            'html' => (string) Markdown::render($f->body),
            'thread' => $comments->map(fn ($c) => ['author' => $c->user?->name, 'official' => $c->is_official, 'html' => (string) Markdown::render($c->body), 'date' => $c->created_at->format('d.m.Y')]),
        ]);
    }

    public function store(Request $request, Project $project)
    {
        $this->gate($project);
        $user = $this->user($request, $project);
        abort_unless($user ? Access::can($user, $project, 'feedback.create') : $project->setting('guest_feedback'), 401);
        $boards = $project->boards()->where('visibility', 'public')->pluck('id');
        $data = $request->validate([
            'title' => 'required|string|min:4|max:160', 'body' => 'required|string|min:10|max:10000',
            'type' => ['required', Rule::in(Feedback::TYPES)], 'board_id' => ['required', Rule::in($boards)], 'website' => 'prohibited',
        ]);
        if ($user) {
            auth()->setUser($user);
        }
        $feedback = FeedbackService::create($project, $user, $data);

        return response()->json(['number' => $feedback->number, 'approved' => $feedback->approved], 201);
    }

    public function vote(Request $request, Project $project, int $number)
    {
        $this->gate($project);
        abort_unless($project->setting('voting_enabled'), 403);
        $user = $this->user($request, $project);
        $hash = ! $user && $project->setting('anonymous_voting') ? Votes::anonymousHash($request->ip(), (string) $request->userAgent()) : null;
        abort_unless($user ? Access::can($user, $project, 'votes.cast') : (bool) $hash, 401);
        $feedback = Visibility::feedback($project, null)->where('number', $number)->with('status')->firstOrFail()->setRelation('project', $project);
        abort_if($feedback->archived_at || $feedback->merged_into_id || ($project->setting('voting_closed_locked') && $feedback->status->is_closed), 403);
        if ($user) {
            auth()->setUser($user);
        }
        $voted = Votes::toggle($feedback, $user, $hash);

        return response()->json(['voted' => $voted, 'count' => $feedback->fresh()->votes_count]);
    }

    public function login(Request $request, Project $project)
    {
        $this->gate($project);
        Login::send($request->validate(['email' => 'required|email|max:190'])['email']);

        return response()->json(['sent' => true]);
    }

    public function verify(Request $request, Project $project)
    {
        $this->gate($project);
        $data = $request->validate(['email' => 'required|email', 'code' => 'required|digits:6']);
        $row = Login::byCode($data['email'], $data['code']);
        $user = $row ? Login::complete($row) : null;
        abort_unless($user, 422, __('Der Code ist ungültig oder abgelaufen.'));

        return response()->json(['token' => Crypt::encryptString(json_encode(['u' => $user->id, 'p' => $project->id, 'e' => time() + 86400 * 14])), 'name' => $user->name]);
    }
}
