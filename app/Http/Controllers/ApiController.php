<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Models\Feedback;
use App\Models\Survey;
use App\Services\Surveys;
use App\Models\Project;
use App\Services\Comments;
use App\Services\FeedbackService;
use App\Services\Votes;
use App\Services\Webhooks;
use App\Support\Access;
use App\Support\Visibility;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ApiController extends Controller
{
    /** Prüft den Token und dass dessen Inhaber noch zum Projektteam gehört. */
    private function token(Request $request, Project $project, bool $write = false): ApiToken
    {
        $token = ApiToken::with('user')->where('token_hash', hash('sha256', (string) $request->bearerToken()))->first();
        abort_unless($token && $request->bearerToken() && $token->project_id === $project->id && Access::manages($token->user, $project), 401, 'Invalid token');
        abort_if($write && ! $token->can_write, 403, 'Read-only token');
        $token->forceFill(['last_used_at' => now()])->save();
        auth()->setUser($token->user);

        return $token;
    }

    private function find(Project $project, int $number): Feedback
    {
        return Visibility::feedback($project, auth()->user())->where('number', $number)->firstOrFail()->setRelation('project', $project);
    }

    public function surveys(Request $request, Project $project)
    {
        $this->token($request, $project);
        abort_unless(Access::can(auth()->user(), $project, 'surveys.manage'), 403);

        return response()->json(['data' => Survey::where('project_id', $project->id)->orderBy('id')->get(['id', 'title', 'status'])]);
    }

    /** Einladung nach einem Kundenkontakt, z. B. aus Ticketsystem oder CRM. */
    public function invite(Request $request, Project $project, int $survey)
    {
        $this->token($request, $project, true);
        abort_unless(Access::can(auth()->user(), $project, 'surveys.manage'), 403);
        $survey = Survey::where('project_id', $project->id)->findOrFail($survey)->setRelation('project', $project);
        abort_unless($survey->isActive(), 409, 'Survey is not active');
        $data = $request->validate([
            'email' => 'required|email|max:190', 'name' => 'nullable|string|max:120', 'reference' => 'nullable|string|max:120',
            'delay_hours' => 'nullable|integer|min:0|max:720',
        ]);
        $hours = (int) ($data['delay_hours'] ?? 0);
        $result = Surveys::invite($survey, $data['email'], $data['name'] ?? null, $data['reference'] ?? null, $hours ? now()->addHours($hours) : null);

        return is_string($result)
            ? response()->json(['data' => ['invited' => false, 'reason' => $result]])
            : response()->json(['data' => ['invited' => true, 'id' => $result->id]], 201);
    }

    public function index(Request $request, Project $project)
    {
        $this->token($request, $project);
        $page = Visibility::feedback($project, auth()->user())->whereNull('merged_into_id')->with('status', 'category', 'board')
            ->when($request->integer('status'), fn ($q, $s) => $q->where('status_id', $s))
            ->when($request->query('q'), fn ($q, $s) => $q->where('title', 'like', '%'.$s.'%'))
            ->orderByDesc($request->query('sort') === 'votes' ? 'votes_count' : 'created_at')
            ->paginate(min(100, max(1, $request->integer('per_page', 25))));

        return response()->json([
            'data' => collect($page->items())->map(fn ($f) => Webhooks::feedback($f->setRelation('project', $project))),
            'meta' => ['page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function show(Request $request, Project $project, int $number)
    {
        $this->token($request, $project);
        $f = $this->find($project, $number);

        return response()->json(['data' => Webhooks::feedback($f) + [
            'thread' => $f->comments()->where('is_internal', false)->whereNull('hidden_at')->with('user')->orderBy('created_at')->get()
                ->map(fn ($c) => Webhooks::comment($c->setRelation('feedback', $f))),
        ]]);
    }

    public function store(Request $request, Project $project)
    {
        $token = $this->token($request, $project, true);
        $data = $request->validate([
            'title' => 'required|string|min:4|max:160', 'body' => 'required|string|min:10|max:10000',
            'type' => ['nullable', Rule::in(Feedback::TYPES)],
            'board_id' => ['nullable', Rule::in($project->boards()->pluck('id'))],
            'category_id' => ['nullable', Rule::in($project->categories()->pluck('id'))],
        ]);
        $data['board_id'] ??= $project->boards()->firstOrFail()->id;
        $feedback = FeedbackService::create($project, $token->user, $data);

        return response()->json(['data' => Webhooks::feedback($feedback)], 201);
    }

    public function comment(Request $request, Project $project, int $number)
    {
        $token = $this->token($request, $project, true);
        $data = $request->validate(['body' => 'required|string|min:2|max:5000']);
        $comment = Comments::create($this->find($project, $number), $token->user, $data['body']);

        return response()->json(['data' => Webhooks::comment($comment)], 201);
    }

    /** Stimme im Namen eines externen Benutzers ("voter" ist dessen Kennung im Fremdsystem). */
    public function vote(Request $request, Project $project, int $number)
    {
        $this->token($request, $project, true);
        $voter = $request->validate(['voter' => 'required|string|max:190'])['voter'];
        $feedback = $this->find($project, $number);
        $voted = Votes::toggle($feedback, null, hash_hmac('sha256', "api|{$project->id}|{$voter}", (string) config('app.key')));

        return response()->json(['voted' => $voted, 'votes' => $feedback->fresh()->votes_count]);
    }

    public function meta(Request $request, Project $project)
    {
        $this->token($request, $project);

        return response()->json(['data' => [
            'boards' => $project->boards()->get(['id', 'name', 'slug']),
            'categories' => $project->categories()->get(['id', 'name']),
            'statuses' => $project->statuses()->get(['id', 'name', 'active']),
        ]]);
    }

    public function roadmap(Request $request, Project $project)
    {
        $this->token($request, $project);

        return response()->json(['data' => Visibility::roadmap($project, auth()->user())->with('column')->orderBy('position')->get()->map(fn ($i) => Webhooks::roadmap($i))]);
    }

    public function changelog(Request $request, Project $project)
    {
        $this->token($request, $project);

        return response()->json(['data' => $project->changelogEntries()->live()->orderByDesc('published_at')->limit(50)->get()
            ->map(fn ($e) => Webhooks::changelog($e->setRelation('project', $project)))]);
    }

    public function open(Request $request, Project $project, string $resource)
    {
        abort_unless($project->isPublic() && ! $project->setting('login_required_to_view'), 404);
        $data = match ($resource) {
            'feedback' => Visibility::feedback($project, null)->whereNull('merged_into_id')->whereNull('archived_at')->with('status', 'category', 'board')
                ->orderByDesc('votes_count')->limit(50)->get()->map(fn ($f) => Webhooks::feedback($f->setRelation('project', $project))),
            'roadmap' => Visibility::roadmap($project, null)->with('column')->orderBy('position')->get()->map(fn ($i) => Webhooks::roadmap($i)),
            default => $project->changelogEntries()->live()->orderByDesc('published_at')->limit(20)->get()->map(fn ($e) => Webhooks::changelog($e->setRelation('project', $project))),
        };
        $response = response()->json(['data' => $data])->header('Vary', 'Origin');
        $origin = $request->headers->get('Origin');
        if ($origin && self::originAllowed($project, $origin)) {
            $response->header('Access-Control-Allow-Origin', $origin);
        }

        return $response;
    }

    public static function originAllowed(Project $project, string $origin): bool
    {
        foreach ((array) $project->setting('allowed_domains') as $domain) {
            if (strcasecmp(rtrim(str_contains($domain, '://') ? $domain : 'https://'.$domain, '/'), $origin) === 0) {
                return true;
            }
        }

        return false;
    }
}
