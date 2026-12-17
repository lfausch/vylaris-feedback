<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Models\Project;
use App\Models\Survey;
use App\Services\Surveys;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ApiController extends Controller
{
    /** Prüft Token und Recht des Token-Inhabers; liefert die Umfrage des Projekts. */
    private function authorizeToken(Request $request, Project $project, string $permission, bool $write = false): void
    {
        $token = ApiToken::with('user')->where('token_hash', hash('sha256', (string) $request->bearerToken()))->first();
        abort_unless($token && $request->bearerToken() && $token->project_id === $project->id && Access::manages($token->user, $project), 401, 'Invalid token');
        abort_if($write && ! $token->can_write, 403, 'Read-only token');
        abort_unless(Access::can($token->user, $project, $permission), 403, 'Missing permission');
        $token->forceFill(['last_used_at' => now()])->save();
        auth()->setUser($token->user);
    }

    private function survey(Project $project, int $id): Survey
    {
        return Survey::where('project_id', $project->id)->with('questions')->findOrFail($id)->setRelation('project', $project);
    }

    private function present(Survey $s): array
    {
        return [
            'id' => $s->id, 'title' => $s->title, 'status' => $s->status, 'anonymous' => $s->anonymous,
            'public_url' => $s->public_link ? route('survey.show', $s->token) : null,
            'responses' => $s->responses()->count(), 'created_at' => $s->created_at->toIso8601String(),
        ];
    }

    private function page(Request $request): int
    {
        return min(100, max(1, $request->integer('per_page', 25)));
    }

    public function index(Request $request, Project $project)
    {
        $this->authorizeToken($request, $project, 'surveys.results');

        return response()->json(['data' => Survey::where('project_id', $project->id)->orderBy('id')->get()->map(fn ($s) => $this->present($s))]);
    }

    public function show(Request $request, Project $project, int $survey)
    {
        $this->authorizeToken($request, $project, 'surveys.results');
        $s = $this->survey($project, $survey);

        return response()->json(['data' => $this->present($s) + [
            'questions' => $s->questions->map(fn ($q) => ['id' => $q->id, 'type' => $q->type, 'label' => $q->label, 'required' => $q->required, 'options' => $q->options]),
        ]]);
    }

    /** Kennzahlen je Frage. */
    public function results(Request $request, Project $project, int $survey)
    {
        $this->authorizeToken($request, $project, 'surveys.results');
        $s = $this->survey($project, $survey);

        return response()->json(['data' => [
            'id' => $s->id, 'title' => $s->title,
            'invited' => $s->invitations()->count(), 'sent' => $s->invitations()->whereNotNull('sent_at')->count(),
            'responses' => $s->responses()->count(), 'poor_ratings' => $s->responses()->where('low', true)->count(),
            'questions' => array_map(fn ($row) => [
                'id' => $row['question']->id, 'type' => $row['question']->type, 'label' => $row['question']->label, 'answered' => $row['count'],
                'average' => $row['average'], 'nps' => $row['nps'],
                'distribution' => collect($row['bars'])->map(fn ($bar, $label) => ['label' => (string) $label, 'count' => $bar['count']])->values(),
                'texts' => $row['texts'],
            ], Surveys::summary($s)),
        ]]);
    }

    public function responses(Request $request, Project $project, int $survey)
    {
        $this->authorizeToken($request, $project, 'surveys.results');
        $s = $this->survey($project, $survey);
        $filter = $request->validate(['since' => 'nullable|date', 'reference' => 'nullable|string|max:120', 'per_page' => 'nullable|integer']);
        $page = $s->responses()->with('invitation')
            ->when($filter['since'] ?? null, fn ($q, $since) => $q->where('created_at', '>=', Carbon::parse($since)->utc()))
            // Bei anonymen Umfragen gibt es keine Referenz, der Filter liefert dann nichts.
            ->when($filter['reference'] ?? null, fn ($q, $ref) => $q->whereHas('invitation', fn ($i) => $i->where('reference', $ref)))
            ->orderBy('id')->paginate($this->page($request));

        return response()->json([
            'data' => collect($page->items())->map(fn ($r) => Surveys::payload($s, $r)),
            'meta' => ['page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /** Stand der Einladungen, z. B. zu einer Ticketnummer. */
    public function invitations(Request $request, Project $project, int $survey)
    {
        $this->authorizeToken($request, $project, 'surveys.manage');
        $s = $this->survey($project, $survey);
        $filter = $request->validate(['reference' => 'nullable|string|max:120', 'email' => 'nullable|email', 'per_page' => 'nullable|integer']);
        $page = $s->invitations()
            ->when($filter['reference'] ?? null, fn ($q, $ref) => $q->where('reference', $ref))
            ->when($filter['email'] ?? null, fn ($q, $email) => $q->where('email', strtolower($email)))
            ->orderByDesc('id')->paginate($this->page($request));

        return response()->json([
            'data' => collect($page->items())->map(fn ($i) => [
                'id' => $i->id, 'email' => $i->email, 'name' => $i->name, 'reference' => $i->reference,
                'send_at' => $i->send_at?->toIso8601String(), 'sent_at' => $i->sent_at?->toIso8601String(),
                'failed' => (bool) $i->failed_at, 'answered' => (bool) $i->responded_at,
            ]),
            'meta' => ['page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /** Umfrage auslösen, z. B. aus Ticketsystem oder CRM. */
    public function invite(Request $request, Project $project, int $survey)
    {
        $this->authorizeToken($request, $project, 'surveys.manage', true);
        $s = $this->survey($project, $survey);
        abort_unless($s->isActive(), 409, 'Survey is not active');
        $data = $request->validate([
            'email' => 'required|email|max:190', 'name' => 'nullable|string|max:120', 'reference' => 'nullable|string|max:120',
            'delay_hours' => 'nullable|integer|min:0|max:720',
        ]);
        $hours = (int) ($data['delay_hours'] ?? 0);
        $result = Surveys::invite($s, $data['email'], $data['name'] ?? null, $data['reference'] ?? null, $hours ? now()->addHours($hours) : null);

        if (! is_string($result) && ! $hours) {
            defer(fn () => Surveys::deliver($result));
        }

        return is_string($result)
            ? response()->json(['data' => ['invited' => false, 'reason' => $result]])
            : response()->json(['data' => ['invited' => true, 'id' => $result->id]], 201);
    }
}
