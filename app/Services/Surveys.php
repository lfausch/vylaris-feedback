<?php

namespace App\Services;

use App\Support\Settings;
use App\Models\Survey;
use App\Models\SurveyInvitation;
use App\Models\SurveyResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class Surveys
{
    public static function create(int $projectId, string $title, bool $template): Survey
    {
        return DB::transaction(function () use ($projectId, $title, $template) {
            $survey = Survey::create([
                'project_id' => $projectId, 'title' => $title, 'token' => Str::random(32),
                'mail_subject' => __('Wie zufrieden waren Sie mit :firma?', ['firma' => '{firma}']),
                'mail_body' => __("Guten Tag :name\n\nSie hatten kürzlich Kontakt mit :firma. Nehmen Sie sich doch gerne 10 Minuten Zeit, um diese kleine Umfrage zur Kundenzufriedenheit auszufüllen.\n\nVielen Dank!", ['name' => '{name}', 'firma' => '{firma}']),
            ]);
            if ($template) {
                $overall = $survey->questions()->create(['type' => 'stars', 'label' => __('Wie zufrieden waren Sie insgesamt?'), 'required' => true, 'position' => 1]);
                $survey->questions()->create(['type' => 'textarea', 'label' => __('Was hätten wir besser machen können?'), 'position' => 2,
                    'condition_question_id' => $overall->id, 'condition_op' => 'lte', 'condition_value' => '3']);
                $survey->questions()->create(['type' => 'single', 'label' => __('Wie haben Sie uns kontaktiert?'), 'options' => [__('Telefon'), __('E-Mail'), __('Vor Ort')], 'position' => 3]);
                $survey->questions()->create(['type' => 'yesno', 'label' => __('Wurde Ihr Anliegen gelöst?'), 'required' => true, 'position' => 4]);
                $survey->questions()->create(['type' => 'nps', 'label' => __('Wie wahrscheinlich ist es, dass Sie uns weiterempfehlen?'), 'position' => 5]);
                $survey->questions()->create(['type' => 'textarea', 'label' => __('Möchten Sie uns noch etwas mitteilen?'), 'position' => 6]);
            }

            return $survey;
        });
    }

    public static function emailHash(string $email): string
    {
        return hash('sha256', strtolower(trim($email)));
    }

    /** Legt eine Einladung an und plant den Versand. Liefert sonst den Grund, warum nicht. */
    public static function invite(Survey $survey, string $email, ?string $name = null, ?string $reference = null, ?\DateTimeInterface $sendAt = null): SurveyInvitation|string
    {
        $email = strtolower(trim($email));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            return 'invalid';
        }
        if (DB::table('survey_optouts')->where(['organization_id' => $survey->project->organization_id, 'email_hash' => self::emailHash($email)])->exists()) {
            return 'optout';
        }
        if ($survey->cooldown_days && $survey->invitations()->where('email', $email)->where('created_at', '>', now()->subDays($survey->cooldown_days))->exists()) {
            return 'recent';
        }
        $invitation = $survey->invitations()->create([
            'email' => $email, 'name' => $name ? Str::limit(trim($name), 117) : null, 'reference' => $reference ? Str::limit(trim($reference), 117) : null,
            'token' => Str::random(24), 'send_at' => $sendAt,
        ]);
        return $invitation;
    }

    /** Verschickt eine Einladung genau einmal und merkt sich, warum es nicht geklappt hat. */
    public static function deliver(SurveyInvitation $invitation): bool
    {
        $invitation->loadMissing('survey.project.organization');
        if (! $invitation->survey->isActive()) {
            return false;
        }
        // Reservieren, damit Sofortversand und Cronjob nicht doppelt senden.
        $claimed = SurveyInvitation::whereKey($invitation->id)->whereNull('sent_at')->whereNull('responded_at')->whereNull('failed_at')
            ->where(fn ($q) => $q->whereNull('claimed_at')->orWhere('claimed_at', '<', now()->subMinutes(10)))
            ->update(['claimed_at' => now()]);
        if (! $claimed) {
            return false;
        }
        $locale = app()->getLocale();
        app()->setLocale($invitation->survey->project->locale ?: 'de');
        try {
            self::mail($invitation->survey, $invitation->email, $invitation->name, route('survey.invited', $invitation->token), route('survey.optout', $invitation->token));
            $invitation->forceFill(['sent_at' => now(), 'send_error' => null])->save();

            return true;
        } catch (Throwable $e) {
            report($e);
            $attempts = $invitation->attempts + 1;
            $invitation->forceFill(['attempts' => $attempts, 'send_error' => Str::limit($e->getMessage(), 480), 'failed_at' => $attempts >= 3 ? now() : null])->save();

            return false;
        } finally {
            app()->setLocale($locale);
        }
    }

    /** Alle fälligen Einladungen. Läuft per Cron und als Ersatz nach Seitenaufrufen. */
    public static function sendDue(int $limit = 50): void
    {
        $until = microtime(true) + 40;
        $due = SurveyInvitation::whereNull('sent_at')->whereNull('responded_at')->whereNull('failed_at')
            ->where(fn ($q) => $q->whereNull('send_at')->orWhere('send_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('claimed_at')->orWhere('claimed_at', '<', now()->subMinutes(10)))
            ->whereHas('survey', fn ($q) => $q->where('status', 'active'))
            ->orderBy('id')->limit($limit)->get();
        foreach ($due as $invitation) {
            if (microtime(true) > $until) {
                break;
            }
            self::deliver($invitation);
        }
    }

    /** Die Einladungsmail; wirft eine Ausnahme, wenn der Mailserver ablehnt. */
    public static function mail(Survey $survey, string $email, ?string $name, string $link, string $optout, string $prefix = ''): void
    {
        $company = $survey->company();
        $replace = fn (string $text) => preg_replace('/[ ]+(?=\r|\n|,|$)/m', '', strtr($text, ['{name}' => (string) $name, '{firma}' => $company]));
        $subject = $prefix.$replace($survey->mail_subject);
        $logo = $survey->project->logo ?: Settings::get('app.logo');
        $data = [
            'company' => $company, 'subject' => $subject, 'link' => $link, 'optout' => $optout,
            'accent' => preg_match('/^#[0-9a-f]{6}$/i', (string) $survey->project->accent) ? $survey->project->accent : '#4f46e5',
            'logo' => $logo && Storage::disk('local')->exists($logo) ? Storage::disk('local')->path($logo) : null,
            'paragraphs' => array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $replace($survey->mail_body))), 'strlen')),
        ];
        $replyTo = $survey->project->organization->survey_reply_to;
        Mail::send(['html' => 'mail.invitation', 'text' => 'mail.invitation-text'], $data, function ($m) use ($email, $name, $company, $subject, $replyTo, $optout) {
            $m->to($email, $name)->from(config('mail.from.address'), $company)->subject($subject);
            if ($replyTo) {
                $m->replyTo($replyTo, $company);
            }
            $m->getHeaders()->addTextHeader('List-Unsubscribe', '<'.$optout.'>');
        });
    }

    /** Ist die Frage bei diesen Antworten sichtbar? */
    public static function visible($question, array $answers): bool
    {
        if (! $question->condition_question_id) {
            return true;
        }
        $given = $answers[$question->condition_question_id] ?? null;
        if ($given === null || $given === '' || $given === []) {
            return false;
        }
        $value = (string) $question->condition_value;

        return match ($question->condition_op) {
            'lte' => is_numeric($given) && (float) $given <= (float) $value,
            'gte' => is_numeric($given) && (float) $given >= (float) $value,
            'neq' => ! in_array($value, array_map('strval', (array) $given), true),
            default => in_array($value, array_map('strval', (array) $given), true),
        };
    }

    /** Prüft die Antworten und speichert sie. Ausgeblendete Fragen werden verworfen. */
    public static function respond(Survey $survey, array $input, ?SurveyInvitation $invitation): ?SurveyResponse
    {
        $answers = $names = $errors = [];
        foreach ($survey->questions as $question) {
            if (! self::visible($question, $answers)) {
                continue;
            }
            $key = 'q'.$question->id;
            $choices = array_map('strval', array_keys($question->choices()));
            $base = [$question->required ? 'required' : 'nullable'];
            $rules = [$key => match ($question->type) {
                'multi' => [...$base, 'array'],
                'text' => [...$base, 'string', 'max:255'],
                'textarea' => [...$base, 'string', 'max:5000'],
                default => [...$base, Rule::in($choices)],
            }];
            if ($question->type === 'multi') {
                $rules["$key.*"] = [Rule::in($choices)];
            }
            $names[$key] = $names["$key.*"] = '"'.$question->label.'"';
            $validator = Validator::make($input, $rules, [], $names);
            if ($validator->fails()) {
                $errors += $validator->errors()->toArray();

                continue;
            }
            $value = $validator->validated()[$key] ?? null;
            if ($value !== null && $value !== '' && $value !== []) {
                $answers[$question->id] = $value;
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        $low = false;
        foreach ($survey->questions as $question) {
            $value = $answers[$question->id] ?? null;
            $low = $low || ($value !== null && (($question->type === 'stars' && $value <= $survey->alert_stars) || ($question->type === 'nps' && $value <= $survey->alert_nps)));
        }

        $response = DB::transaction(function () use ($survey, $invitation, $answers, $low) {
            // Anonym: keine Verknüpfung zur Person und nur das Datum, damit sich nichts zuordnen lässt.
            $time = $survey->anonymous ? now()->startOfDay() : now();
            if ($invitation && ! SurveyInvitation::whereKey($invitation->id)->whereNull('responded_at')->update(['responded_at' => $time])) {
                return null;
            }

            return $survey->responses()->create(['invitation_id' => $survey->anonymous ? null : $invitation?->id, 'answers' => $answers, 'low' => $low, 'created_at' => $time]);
        });
        if ($response) {
            Webhooks::dispatch($survey->project, 'survey.response', ['survey' => ['id' => $survey->id, 'title' => $survey->title]] + self::payload($survey, $response));
        }
        if ($response && $low && $survey->alert_email) {
            self::alert($survey, $response);
        }

        return $response;
    }

    private static function alert(Survey $survey, SurveyResponse $response): void
    {
        $who = $response->invitation;
        $lines = [__('In der Umfrage «:title» ist eine schlechte Bewertung eingegangen.', ['title' => $survey->title])];
        if ($who) {
            $lines[] = trim($who->name.' <'.$who->email.'>'.($who->reference ? ' · '.$who->reference : ''));
        }
        foreach ($survey->questions as $q) {
            if (isset($response->answers[$q->id])) {
                $lines[] = $q->label.":\n".self::display($q, $response->answers[$q->id]);
            }
        }
        $lines[] = route('admin.surveys.results', [$survey->project, $survey->id]);
        dispatch(function () use ($survey, $lines) {
            Mail::raw(implode("\n\n", $lines), fn ($m) => $m->to($survey->alert_email)->subject(__('Schlechte Bewertung: :title', ['title' => $survey->title])));
        })->catch(fn (Throwable $e) => report($e));
    }

    /** Eine Antwort für API und Webhook. Bei anonymen Umfragen ohne Person und nur mit Datum. */
    public static function payload(Survey $survey, SurveyResponse $response): array
    {
        $who = $survey->anonymous ? null : $response->invitation;

        return [
            'response_id' => $response->id,
            'created_at' => $survey->anonymous ? $response->created_at->toDateString() : $response->created_at->toIso8601String(),
            'poor_rating' => $response->low,
            'contact' => $who ? ['name' => $who->name, 'email' => $who->email, 'reference' => $who->reference] : null,
            'answers' => $survey->questions->filter(fn ($q) => isset($response->answers[$q->id]))
                ->map(fn ($q) => ['question_id' => $q->id, 'label' => $q->label, 'value' => $response->answers[$q->id]])->values()->all(),
        ];
    }

    public static function display($question, mixed $value): string
    {
        $choices = $question->choices();

        return implode(', ', array_map(fn ($v) => (string) ($choices[$v] ?? $v), (array) $value));
    }

    /** Kennzahlen je Frage für die Auswertung. */
    public static function summary(Survey $survey): array
    {
        $responses = $survey->responses()->latest('id')->get();

        return $survey->questions->map(function ($q) use ($responses) {
            $values = $responses->map(fn ($r) => $r->answers[$q->id] ?? null)->filter(fn ($v) => $v !== null)->values();
            $row = ['question' => $q, 'count' => $values->count(), 'texts' => [], 'bars' => [], 'average' => null, 'nps' => null];
            if (! $q->choices()) {
                $row['texts'] = $values->take(100)->all();

                return $row;
            }
            $flat = $values->flatten()->map(fn ($v) => (string) $v)->countBy();
            foreach ($q->choices() as $value => $label) {
                $row['bars'][(string) $label] = ['count' => $flat->get((string) $value, 0), 'color' => 'var(--accent)'];
            }
            if ($values->count() && in_array($q->type, ['stars', 'nps'], true)) {
                $row['average'] = round($values->avg(), 1);
                if ($q->type === 'nps') {
                    $row['nps'] = (int) round(($values->filter(fn ($v) => $v >= 9)->count() - $values->filter(fn ($v) => $v <= 6)->count()) / $values->count() * 100);
                }
            }

            return $row;
        })->all();
    }

    /** Tabelle aller Antworten für den Export, erste Zeile sind die Überschriften. */
    public static function table(Survey $survey): array
    {
        $head = [__('Datum')];
        if (! $survey->anonymous) {
            array_push($head, __('Name'), __('E-Mail-Adresse'), __('Referenz'));
        }
        $rows = [[...$head, ...$survey->questions->pluck('label')]];
        foreach ($survey->responses()->with('invitation')->orderBy('id')->get() as $r) {
            $row = [$r->created_at->timezone('Europe/Zurich')->format($survey->anonymous ? 'd.m.Y' : 'd.m.Y H:i')];
            if (! $survey->anonymous) {
                array_push($row, (string) $r->invitation?->name, (string) $r->invitation?->email, (string) $r->invitation?->reference);
            }
            foreach ($survey->questions as $q) {
                $row[] = isset($r->answers[$q->id]) ? self::display($q, $r->answers[$q->id]) : '';
            }
            $rows[] = $row;
        }

        return $rows;
    }
}
