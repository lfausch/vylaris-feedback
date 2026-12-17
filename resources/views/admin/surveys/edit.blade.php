<x-admin :title="$survey->title" :project="$project">
    @include('admin.surveys.tabs')

    <section class="mb-6">
        <h2 class="h2 mb-2">{{ __('Fragen') }}</h2>
        @foreach($survey->questions as $q)
            <div class="card mb-2 flex flex-wrap items-start gap-2 p-3">
                <details class="min-w-0 flex-1">
                    <summary class="cursor-pointer"><span class="font-semibold">{{ $loop->iteration }}. {{ $q->label }}</span>
                        <span class="hint block">{{ \App\Models\SurveyQuestion::typeLabels()[$q->type] }}@if($q->required) · {{ __('Pflichtfrage') }}@endif @if($q->condition_question_id) · {{ __('bedingt') }}@endif</span></summary>
                    <form method="post" action="{{ route('admin.surveys.questions.update', [$project, $survey->id, $q->id]) }}" class="mt-3">
                        @csrf @method('put')
                        @include('admin.surveys.question', ['q' => $q])
                        <button class="btn btn-primary btn-sm">{{ __('Speichern') }}</button>
                    </form>
                </details>
                @foreach(['up' => ['bx-up-arrow-alt', __('Nach oben')], 'down' => ['bx-down-arrow-alt', __('Nach unten')]] as $direction => [$icon, $label])
                    <form method="post" action="{{ route('admin.surveys.questions.move', [$project, $survey->id, $q->id]) }}">@csrf<input type="hidden" name="direction" value="{{ $direction }}"><button class="btn btn-sm" aria-label="{{ $label }}" title="{{ $label }}"><i class="bx {{ $icon }}"></i></button></form>
                @endforeach
                <form method="post" action="{{ route('admin.surveys.questions.destroy', [$project, $survey->id, $q->id]) }}" data-confirm="{{ __('Frage löschen?') }}">@csrf @method('delete')<button class="btn btn-sm btn-danger" aria-label="{{ __('Löschen') }}" title="{{ __('Löschen') }}"><i class="bx bx-trash"></i></button></form>
            </div>
        @endforeach
        <details class="card pad" @if($survey->questions->isEmpty()) open @endif>
            <summary class="cursor-pointer font-semibold"><i class="bx bx-plus"></i> {{ __('Frage hinzufügen') }}</summary>
            <form method="post" action="{{ route('admin.surveys.questions.store', [$project, $survey->id]) }}" class="mt-3">
                @csrf
                @include('admin.surveys.question', ['q' => null])
                <button class="btn btn-primary">{{ __('Hinzufügen') }}</button>
            </form>
        </details>
    </section>

    <form method="post" action="{{ route('admin.surveys.update', [$project, $survey->id]) }}" class="card pad mb-4" data-guard>
        @csrf @method('put')
        <h2 class="h2 mb-3">{{ __('Einstellungen') }}</h2>
        <x-field name="title" :label="__('Titel')" :value="$survey->title" required />
        <x-field name="status" :label="__('Status')" :value="$survey->status" :options="['draft' => __('Entwurf'), 'active' => __('Aktiv'), 'closed' => __('Abgeschlossen')]" :hint="__('Nur aktive Umfragen können ausgefüllt und verschickt werden.')" />
        <x-field name="description" type="textarea" :label="__('Einleitung')" :value="$survey->description" rows="3" />
        <x-field name="thanks" type="textarea" :label="__('Dankestext')" :value="$survey->thanks" rows="2" />
        <label class="check mb-3"><input type="checkbox" name="anonymous" value="1" @checked($survey->anonymous) @disabled($survey->responses()->exists())><span>{{ __('Anonym: Antworten nicht mit Personen verknüpfen (nach der ersten Antwort nicht mehr änderbar)') }}</span></label>
        <label class="check mb-4"><input type="checkbox" name="public_link" value="1" @checked($survey->public_link)><span>{{ __('Öffentlichen Link aktivieren') }}</span></label>
        @if($survey->public_link)<label class="field block"><span class="label">{{ __('Öffentlicher Link') }}</span><input class="input" readonly value="{{ route('survey.show', $survey->token) }}"></label>@endif

        <h3 class="h2 mt-6 mb-3">{{ __('Einladungsmail') }}</h3>
        <x-field name="mail_subject" :label="__('Betreff')" :value="$survey->mail_subject" required />
        <x-field name="mail_body" type="textarea" :label="__('Text')" :value="$survey->mail_body" rows="8" required :hint="__('Platzhalter: {name} und {firma}. Der Link zur Umfrage und der Abmeldelink werden automatisch angehängt.')" />
        <x-field name="cooldown_days" type="number" :label="__('Sperrfrist in Tagen')" :value="$survey->cooldown_days" min="0" max="365" :hint="__('Dieselbe Adresse wird in diesem Zeitraum nicht erneut eingeladen. 0 schaltet die Sperre ab.')" required />

        <h3 class="h2 mt-6 mb-3">{{ __('Alarm bei schlechter Bewertung') }}</h3>
        <x-field name="alert_email" type="email" :label="__('Alarm an E-Mail-Adresse')" :value="$survey->alert_email" :hint="__('Leer: kein Alarm.')" />
        <div class="grid gap-3 sm:grid-cols-2">
            <x-field name="alert_stars" type="number" :label="__('Alarm bei höchstens so vielen Sternen')" :value="$survey->alert_stars" min="1" max="5" required />
            <x-field name="alert_nps" type="number" :label="__('Alarm bei höchstens diesem Skalenwert')" :value="$survey->alert_nps" min="0" max="10" required />
        </div>
        <button class="btn btn-primary">{{ __('Speichern') }}</button>
    </form>

    <form method="post" action="{{ route('admin.surveys.destroy', [$project, $survey->id]) }}" data-confirm="{{ __('Umfrage mit allen Antworten und Einladungen löschen?') }}">
        @csrf @method('delete')<button class="btn btn-danger">{{ __('Umfrage löschen') }}</button>
    </form>
</x-admin>
