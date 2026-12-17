<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Services\Audit;
use App\Services\Spreadsheet;
use App\Services\Surveys;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SurveyController extends Controller
{
    private function survey(int $id): Survey
    {
        return Survey::findOrFail($id);
    }

    /** Startseite: alle Umfragen. */
    public function index()
    {
        return view('admin.dashboard', ['surveys' => Survey::withCount(['invitations', 'responses'])->latest('id')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['title' => 'required|string|max:160']);
        $survey = Surveys::create($data['title'], $request->boolean('template'));
        Audit::log('survey.created', $survey->title);

        return redirect()->route('admin.surveys.edit', $survey->id);
    }

    public function edit(int $survey)
    {
        return view('admin.surveys.edit', ['survey' => $this->survey($survey)->load('questions')]);
    }

    /** Ansicht für Ausfüllende, ohne etwas zu speichern. */
    public function preview(int $survey)
    {
        $survey = $this->survey($survey)->load('questions');
        app()->setLocale(Settings::get('app.default_locale'));

        return view('survey.show', ['survey' => $survey, 'state' => 'open', 'action' => '', 'preview' => true]);
    }

    /** Speichert nur, was das jeweilige Formular mitschickt. */
    public function update(Request $request, int $survey)
    {
        $survey = $this->survey($survey);
        $data = $request->validate([
            'title' => 'sometimes|required|string|max:160', 'description' => 'sometimes|nullable|string|max:2000', 'thanks' => 'sometimes|nullable|string|max:1000',
            'mail_subject' => 'sometimes|required|string|max:160', 'mail_body' => 'sometimes|required|string|max:5000',
            'cooldown_days' => 'sometimes|required|integer|min:0|max:365', 'alert_email' => 'sometimes|nullable|email|max:190',
            'alert_stars' => 'sometimes|required|integer|min:1|max:5', 'alert_nps' => 'sometimes|required|integer|min:0|max:10',
        ]);
        foreach (['anonymous', 'public_link'] as $flag) {
            // Nach der ersten Antwort darf die Anonymität nicht mehr aufgehoben oder eingeführt werden.
            if ($request->has($flag) && ! ($flag === 'anonymous' && $survey->responses()->exists())) {
                $data[$flag] = $request->boolean($flag);
            }
        }
        $survey->update($data);
        Audit::log('survey.updated', $survey->title);

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('status', __('Gespeichert.'));
    }

    private function activate(Survey $survey): bool
    {
        if (! $survey->questions()->exists()) {
            return false;
        }
        $survey->update(['status' => 'active']);
        // Liegengebliebene Einladungen gleich nachholen.
        defer(fn () => Surveys::sendDue());

        return true;
    }

    public function status(Request $request, int $survey)
    {
        $survey = $this->survey($survey);
        $status = $request->validate(['status' => 'required|in:draft,active,closed'])['status'];
        if ($status === 'active' && ! $this->activate($survey)) {
            return back()->withErrors(['status' => __('Lege zuerst mindestens eine Frage an.')]);
        }
        $survey->update(['status' => $status]);
        Audit::log('survey.updated', $survey->title);

        return back()->with('status', $status === 'active' ? __('Die Umfrage ist aktiv.') : __('Gespeichert.'));
    }

    public function destroy(int $survey)
    {
        $survey = $this->survey($survey);
        Audit::log('survey.deleted', $survey->title);
        $survey->delete();

        return redirect()->route('admin.dashboard')->with('status', __('Gelöscht.'));
    }

    private function question(Request $request, Survey $survey, ?SurveyQuestion $question): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(SurveyQuestion::TYPES)], 'label' => 'required|string|max:255', 'help' => 'nullable|string|max:500',
            'options' => 'nullable|array|max:30', 'options.*' => 'nullable|string|max:200',
            'condition_question_id' => 'nullable|integer', 'condition_op' => 'nullable|in:eq,neq,lte,gte', 'condition_value' => 'nullable|string|max:255',
        ]);
        $choice = in_array($data['type'], ['single', 'multi'], true);
        $options = array_values(array_unique(array_filter(array_map(fn ($o) => trim((string) $o), $data['options'] ?? []), 'strlen')));
        if ($choice && count($options) < 2) {
            throw \Illuminate\Validation\ValidationException::withMessages(['options' => __('Bitte mindestens zwei Antwortmöglichkeiten angeben.')]);
        }
        $data['options'] = $choice ? $options : null;
        $data['required'] = $request->boolean('required');

        // Bedingungen dürfen nur auf frühere Fragen mit Auswahl zeigen.
        $parent = ($data['condition_question_id'] ?? null) ? $survey->questions->firstWhere('id', (int) $data['condition_question_id']) : null;
        $position = $question?->position ?? PHP_INT_MAX;
        if ($parent && $parent->choices() && $parent->position < $position && array_key_exists((string) ($data['condition_value'] ?? ''), $parent->choices())) {
            $data['condition_op'] ??= 'eq';
        } else {
            $data['condition_question_id'] = $data['condition_op'] = $data['condition_value'] = null;
        }

        return $data;
    }

    private function toQuestion(Survey $survey, SurveyQuestion $question)
    {
        return redirect()->to(route('admin.surveys.edit', $survey->id).'#q'.$question->id);
    }

    /** Ein Klick auf einen Fragetyp legt sofort eine ausfüllbare Frage an. */
    public function storeQuestion(Request $request, int $survey)
    {
        $survey = $this->survey($survey);
        abort_if($survey->questions->count() >= 50, 422);
        $type = $request->validate(['type' => ['required', Rule::in(SurveyQuestion::TYPES)]])['type'];
        $question = $survey->questions()->create([
            'type' => $type, 'label' => __('Neue Frage'), 'required' => false, 'position' => (int) $survey->questions->max('position') + 1,
            'options' => in_array($type, ['single', 'multi'], true) ? [__('Option 1'), __('Option 2')] : null,
        ]);

        return $this->toQuestion($survey, $question);
    }

    public function duplicateQuestion(int $survey, int $question)
    {
        $survey = $this->survey($survey);
        abort_if($survey->questions->count() >= 50, 422);
        $source = $survey->questions()->findOrFail($question);
        $survey->questions()->where('position', '>', $source->position)->increment('position');
        $copy = $source->replicate();
        $copy->position = $source->position + 1;
        $copy->save();

        return $this->toQuestion($survey, $copy);
    }

    public function updateQuestion(Request $request, int $survey, int $question)
    {
        $survey = $this->survey($survey);
        $question = $survey->questions()->findOrFail($question);
        $question->update($this->question($request, $survey, $question));

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('status', __('Gespeichert.'));
    }

    public function moveQuestion(Request $request, int $survey, int $question)
    {
        $survey = $this->survey($survey);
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

    public function destroyQuestion(int $survey, int $question)
    {
        $survey = $this->survey($survey);
        $survey->questions()->findOrFail($question)->delete();
        $this->dropInvalidConditions($survey);

        return back();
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

    public function invitations(int $survey)
    {
        $survey = $this->survey($survey);
        $last = Cache::get('cron.last');

        return view('admin.surveys.invitations', [
            'survey' => $survey, 'invitations' => $survey->invitations()->latest('id')->paginate(50),
            'smtp' => (bool) Settings::get('mail.host'),
            'cronOk' => $last && Carbon::parse($last)->gt(now()->subMinutes(5)),
        ]);
    }

    public function invite(Request $request, int $survey)
    {
        $survey = $this->survey($survey);
        $data = $request->validate(['recipients' => 'required|string|max:20000', 'send_at' => 'nullable|date', 'reference' => 'nullable|string|max:120']);
        if (! $survey->isActive() && ! ($request->boolean('activate') && $this->activate($survey))) {
            return back()->withInput()->withErrors(['recipients' => __('Die Umfrage muss aktiv sein, bevor Einladungen verschickt werden können.')]);
        }
        $sendAt = filled($data['send_at'] ?? null) ? Carbon::parse($data['send_at'], 'Europe/Zurich')->utc() : null;
        $sendAt = $sendAt?->isFuture() ? $sendAt->setTimezone(config('app.timezone')) : null;

        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $data['recipients'])), 'strlen'));
        $skipped = ['invalid' => 0, 'optout' => 0, 'recent' => 0];
        $created = [];
        foreach (array_slice($lines, 0, 500) as $line) {
            // "Name <mail>", "Name; mail" oder nur die Adresse.
            preg_match('/[^\s<>;,]+@[^\s<>;,]+/', $line, $m);
            $email = $m[0] ?? '';
            $name = trim(str_replace([$email, '<>'], '', $line), " \t;,<>\"");
            $result = Surveys::invite($survey, $email, $name ?: null, $data['reference'] ?? null, $sendAt);
            if (is_string($result)) {
                $skipped[$result]++;
            } else {
                $created[] = $result;
            }
        }
        Audit::log('survey.invited', $survey->title, ['count' => count($created)]);

        $messages = $errors = [];
        if ($sendAt) {
            $messages[] = __('Einladungen geplant: :count.', ['count' => count($created)]);
        } elseif (count($created) <= 10) {
            // Wenige Adressen sofort verschicken, damit Fehler direkt sichtbar sind.
            $sent = 0;
            foreach ($created as $invitation) {
                if (Surveys::deliver($invitation)) {
                    $sent++;
                } else {
                    $errors[] = $invitation->email.': '.$invitation->fresh()->send_error;
                }
            }
            $messages[] = __('Einladungen verschickt: :count.', ['count' => $sent]);
        } else {
            defer(fn () => Surveys::sendDue(500));
            $messages[] = __('Einladungen werden jetzt verschickt: :count. Lade die Seite neu, um den Stand zu sehen.', ['count' => count($created)]);
        }
        if (array_sum($skipped)) {
            $messages[] = __('Übersprungen: :recent kürzlich eingeladen, :optout abgemeldet, :invalid ungültig.', $skipped);
        }
        if (count($lines) > 500) {
            $messages[] = __('Pro Durchgang werden höchstens 500 Zeilen verarbeitet.');
        }
        $back = back()->with('status', implode(' ', $messages));

        return $errors ? $back->withErrors(['send' => array_map(fn ($e) => __('Versand fehlgeschlagen').' – '.$e, $errors)]) : $back;
    }

    public function resend(int $survey, int $invitation)
    {
        $survey = $this->survey($survey);
        $invitation = $survey->invitations()->whereNull('responded_at')->findOrFail($invitation);
        $invitation->forceFill(['sent_at' => null, 'failed_at' => null, 'claimed_at' => null, 'attempts' => 0, 'send_at' => null])->save();
        if (! $survey->isActive()) {
            return back()->withErrors(['send' => __('Die Umfrage muss aktiv sein, bevor Einladungen verschickt werden können.')]);
        }

        return Surveys::deliver($invitation)
            ? back()->with('status', __('Einladungen verschickt: :count.', ['count' => 1]))
            : back()->withErrors(['send' => __('Versand fehlgeschlagen').' – '.$invitation->fresh()->send_error]);
    }

    public function testMail(int $survey)
    {
        $survey = $this->survey($survey);
        $user = auth()->user();
        $link = route('admin.surveys.preview', $survey->id);
        try {
            Surveys::mail($survey, $user->email, $user->name, $link, $link, '[Test] ');
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['send' => __('Versand fehlgeschlagen').' – '.\Illuminate\Support\Str::limit($e->getMessage(), 300)]);
        }

        return back()->with('status', __('Testmail an :email verschickt.', ['email' => $user->email]));
    }

    public function destroyInvitation(int $survey, int $invitation)
    {
        $this->survey($survey)->invitations()->findOrFail($invitation)->delete();

        return back()->with('status', __('Gelöscht.'));
    }

    public function results(int $survey)
    {
        $survey = $this->survey($survey)->load('questions');

        return view('admin.surveys.results', [
            'survey' => $survey, 'summary' => Surveys::summary($survey),
            'responses' => $survey->responses()->with('invitation')->latest('id')->paginate(25),
            'stats' => [
                'sent' => $survey->invitations()->whereNotNull('sent_at')->count(), 'replied' => $survey->invitations()->whereNotNull('responded_at')->count(),
                'answered' => $survey->responses()->count(), 'low' => $survey->responses()->where('low', true)->count(),
            ],
        ]);
    }

    public function export(int $survey, string $format)
    {
        $survey = $this->survey($survey)->load('questions');
        $rows = Surveys::table($survey);
        $body = $format === 'xlsx' ? Spreadsheet::xlsx($rows) : Spreadsheet::csv($rows);
        Audit::log('survey.exported', $survey->title);

        return response($body, 200, [
            'Content-Type' => $format === 'xlsx' ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.(Str::slug($survey->title) ?: 'umfrage').'.'.$format.'"',
        ]);
    }

    public function destroyResponse(int $survey, int $response)
    {
        $this->survey($survey)->responses()->findOrFail($response)->delete();

        return back()->with('status', __('Gelöscht.'));
    }
}
