<?php

namespace App\Http\Controllers\Admin;

use App\Jobs\SendSurveyInvitation;
use App\Models\Project;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Services\Audit;
use App\Services\Spreadsheet;
use App\Services\Surveys;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SurveyController extends AdminController
{
    private function survey(Project $project, int $id, string $permission = 'surveys.manage'): Survey
    {
        $this->need($project, $permission);

        return Survey::where('project_id', $project->id)->findOrFail($id)->setRelation('project', $project);
    }

    public function index(Project $project)
    {
        $this->need($project, 'surveys.results');

        return view('admin.surveys.index', ['project' => $project, 'surveys' => Survey::where('project_id', $project->id)->withCount(['invitations', 'responses'])->latest('id')->get()]);
    }

    public function store(Request $request, Project $project)
    {
        $this->need($project, 'surveys.manage');
        $data = $request->validate(['title' => 'required|string|max:160']);
        $survey = Surveys::create($project->id, $data['title'], $request->boolean('template'));
        Audit::log('survey.created', $project, $survey->title);

        return redirect()->route('admin.surveys.edit', [$project, $survey->id]);
    }

    public function edit(Project $project, int $survey)
    {
        return view('admin.surveys.edit', ['project' => $project, 'survey' => $this->survey($project, $survey)->load('questions')]);
    }

    public function update(Request $request, Project $project, int $survey)
    {
        $survey = $this->survey($project, $survey);
        $data = $request->validate([
            'title' => 'required|string|max:160', 'description' => 'nullable|string|max:2000', 'thanks' => 'nullable|string|max:1000',
            'status' => 'required|in:draft,active,closed', 'mail_subject' => 'required|string|max:160', 'mail_body' => 'required|string|max:5000',
            'cooldown_days' => 'required|integer|min:0|max:365', 'alert_email' => 'nullable|email|max:190',
            'alert_stars' => 'required|integer|min:1|max:5', 'alert_nps' => 'required|integer|min:0|max:10',
        ]);
        // Nach der ersten Antwort darf die Anonymität nicht mehr aufgehoben oder eingeführt werden.
        if (! $survey->responses()->exists()) {
            $data['anonymous'] = $request->boolean('anonymous');
        }
        if ($data['status'] === 'active' && ! $survey->questions()->exists()) {
            return back()->withInput()->withErrors(['status' => __('Lege zuerst mindestens eine Frage an.')]);
        }
        $wasActive = $survey->isActive();
        $survey->update($data + ['public_link' => $request->boolean('public_link')]);
        // Beim (erneuten) Aktivieren liegengebliebene Einladungen wieder einplanen.
        if (! $wasActive && $survey->isActive()) {
            foreach ($survey->invitations()->whereNull('sent_at')->whereNull('responded_at')->get() as $invitation) {
                $job = SendSurveyInvitation::dispatch($invitation->id);
                if ($invitation->send_at?->isFuture()) {
                    $job->delay($invitation->send_at);
                }
            }
        }
        Audit::log('survey.updated', $project, $survey->title);

        return back()->with('status', __('Gespeichert.'));
    }

    public function destroy(Project $project, int $survey)
    {
        $survey = $this->survey($project, $survey);
        Audit::log('survey.deleted', $project, $survey->title);
        $survey->delete();

        return redirect()->route('admin.surveys', $project)->with('status', __('Gelöscht.'));
    }

    private function question(Request $request, Survey $survey, ?SurveyQuestion $question): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(SurveyQuestion::TYPES)], 'label' => 'required|string|max:255', 'help' => 'nullable|string|max:500',
            'options' => 'nullable|string|max:3000', 'condition_question_id' => 'nullable|integer', 'condition_op' => 'nullable|in:eq,neq,lte,gte',
            'condition_value' => 'nullable|string|max:255',
        ]);
        $options = array_values(array_unique(array_filter(array_map(fn ($o) => Str::limit(trim($o), 200, ''), preg_split('/\R/', (string) ($data['options'] ?? ''))), 'strlen')));
        if (in_array($data['type'], ['single', 'multi'], true) && count($options) < 2) {
            throw \Illuminate\Validation\ValidationException::withMessages(['options' => __('Bitte mindestens zwei Antwortmöglichkeiten angeben, eine pro Zeile.')]);
        }
        $data['options'] = in_array($data['type'], ['single', 'multi'], true) ? $options : null;
        $data['required'] = $request->boolean('required');

        // Bedingungen dürfen nur auf frühere Fragen mit Auswahl zeigen.
        $parent = ($data['condition_question_id'] ?? null) ? $survey->questions->firstWhere('id', (int) $data['condition_question_id']) : null;
        $position = $question?->position ?? PHP_INT_MAX;
        if ($parent && $parent->choices() && $parent->position < $position && filled($data['condition_value'] ?? null)) {
            $value = trim($data['condition_value']);
            if ($parent->type === 'yesno') {
                $value = in_array(mb_strtolower($value), ['yes', 'ja', mb_strtolower(__('Ja'))], true) ? 'yes' : 'no';
            }
            $data['condition_value'] = $value;
            $data['condition_op'] ??= 'eq';
        } else {
            $data['condition_question_id'] = $data['condition_op'] = $data['condition_value'] = null;
        }

        return $data;
    }

    public function storeQuestion(Request $request, Project $project, int $survey)
    {
        $survey = $this->survey($project, $survey);
        abort_if($survey->questions->count() >= 50, 422);
        $data = $this->question($request, $survey, null);
        $survey->questions()->create($data + ['position' => (int) $survey->questions->max('position') + 1]);

        return back()->with('status', __('Gespeichert.'));
    }

    public function updateQuestion(Request $request, Project $project, int $survey, int $question)
    {
        $survey = $this->survey($project, $survey);
        $question = $survey->questions()->findOrFail($question);
        $question->update($this->question($request, $survey, $question));

        return back()->with('status', __('Gespeichert.'));
    }

    public function moveQuestion(Request $request, Project $project, int $survey, int $question)
    {
        $survey = $this->survey($project, $survey);
        $list = $survey->questions->values();
        $index = $list->search(fn ($q) => $q->id === $question);
        abort_if($index === false, 404);
        $other = $index + ($request->input('direction') === 'up' ? -1 : 1);
        if (isset($list[$other])) {
            $ids = $list->pluck('id')->all();
            [$ids[$index], $ids[$other]] = [$ids[$other], $ids[$index]];
            foreach ($ids as $position => $id) {
                $survey->questions()->whereKey($id)->update(['position' => $position + 1]);
            }
            $this->dropInvalidConditions($survey);
        }

        return back();
    }

    public function destroyQuestion(Project $project, int $survey, int $question)
    {
        $survey = $this->survey($project, $survey);
        $survey->questions()->findOrFail($question)->delete();
        $this->dropInvalidConditions($survey);

        return back()->with('status', __('Gelöscht.'));
    }

    private function dropInvalidConditions(Survey $survey): void
    {
        $seen = [];
        foreach ($survey->questions()->get() as $q) {
            if ($q->condition_question_id && ! in_array($q->condition_question_id, $seen, true)) {
                $q->update(['condition_question_id' => null, 'condition_op' => null, 'condition_value' => null]);
            }
            $seen[] = $q->id;
        }
    }

    public function invitations(Project $project, int $survey)
    {
        $survey = $this->survey($project, $survey);

        return view('admin.surveys.invitations', ['project' => $project, 'survey' => $survey, 'invitations' => $survey->invitations()->latest('id')->paginate(50)]);
    }

    public function invite(Request $request, Project $project, int $survey)
    {
        $survey = $this->survey($project, $survey);
        if (! $survey->isActive()) {
            return back()->withInput()->withErrors(['recipients' => __('Die Umfrage muss aktiv sein, bevor Einladungen verschickt werden können.')]);
        }
        $data = $request->validate(['recipients' => 'required|string|max:20000', 'send_at' => 'nullable|date', 'reference' => 'nullable|string|max:120']);
        $sendAt = filled($data['send_at'] ?? null) ? Carbon::parse($data['send_at'], 'Europe/Zurich')->utc() : null;
        $sendAt = $sendAt?->isFuture() ? $sendAt->setTimezone(config('app.timezone')) : null;

        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $data['recipients'])), 'strlen'));
        $counts = ['ok' => 0, 'invalid' => 0, 'optout' => 0, 'recent' => 0];
        foreach (array_slice($lines, 0, 500) as $line) {
            // "Name <mail>", "Name; mail" oder nur die Adresse.
            preg_match('/[^\s<>;,]+@[^\s<>;,]+/', $line, $m);
            $email = $m[0] ?? '';
            $name = trim(str_replace([$email, '<>'], '', $line), " \t;,<>\"");
            $result = Surveys::invite($survey, $email, $name ?: null, $data['reference'] ?? null, $sendAt);
            $counts[is_string($result) ? $result : 'ok']++;
        }
        Audit::log('survey.invited', $project, $survey->title, ['count' => $counts['ok']]);

        return back()->with('status', __(':ok Einladungen eingeplant. Übersprungen: :recent kürzlich eingeladen, :optout abgemeldet, :invalid ungültig.', $counts)
            .(count($lines) > 500 ? ' '.__('Pro Durchgang werden höchstens 500 Zeilen verarbeitet.') : ''));
    }

    public function destroyInvitation(Project $project, int $survey, int $invitation)
    {
        $this->survey($project, $survey)->invitations()->findOrFail($invitation)->delete();

        return back()->with('status', __('Gelöscht.'));
    }

    public function results(Project $project, int $survey)
    {
        $survey = $this->survey($project, $survey, 'surveys.results')->load('questions');

        return view('admin.surveys.results', [
            'project' => $project, 'survey' => $survey, 'summary' => Surveys::summary($survey),
            'responses' => $survey->responses()->with('invitation')->latest('id')->paginate(25),
            'stats' => [
                'invited' => $survey->invitations()->count(), 'sent' => $survey->invitations()->whereNotNull('sent_at')->count(),
                'answered' => $survey->responses()->count(), 'low' => $survey->responses()->where('low', true)->count(),
            ],
        ]);
    }

    public function export(Project $project, int $survey, string $format)
    {
        $survey = $this->survey($project, $survey, 'surveys.results')->load('questions');
        $rows = Surveys::table($survey);
        $body = $format === 'xlsx' ? Spreadsheet::xlsx($rows) : Spreadsheet::csv($rows);
        Audit::log('survey.exported', $project, $survey->title);

        return response($body, 200, [
            'Content-Type' => $format === 'xlsx' ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.(Str::slug($survey->title) ?: 'umfrage').'.'.$format.'"',
        ]);
    }

    public function destroyResponse(Project $project, int $survey, int $response)
    {
        $this->survey($project, $survey)->responses()->findOrFail($response)->delete();

        return back()->with('status', __('Gelöscht.'));
    }
}
