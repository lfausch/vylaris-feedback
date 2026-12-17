<x-admin :title="$survey->title" :project="$project">
    @include('admin.surveys.tabs')

    <form method="post" action="{{ route('admin.surveys.update', [$project, $survey->id]) }}" class="card pad mb-4" data-autosave data-saved="{{ __('Gespeichert') }}">
        @csrf @method('put')
        <label class="field block"><span class="label">{{ __('Titel') }}</span><input class="input text-lg font-semibold" name="title" value="{{ $survey->title }}" maxlength="160" required></label>
        <label class="block"><span class="label">{{ __('Einleitung') }}</span><textarea class="input" name="description" rows="2" maxlength="2000">{{ $survey->description }}</textarea></label>
        <div class="mt-2 flex items-center justify-end gap-3"><span class="hint" data-state role="status"></span><button class="btn btn-sm" data-save>{{ __('Speichern') }}</button></div>
    </form>

    @foreach($survey->questions as $q)
        @include('admin.surveys.question', ['q' => $q, 'number' => $loop->iteration, 'first' => $loop->first, 'last' => $loop->last])
    @endforeach

    <form method="post" action="{{ route('admin.surveys.questions.store', [$project, $survey->id]) }}" class="mb-6 rounded-2xl border border-dashed border-line p-4">
        @csrf
        <p class="h2 mb-3">{{ __('Frage hinzufügen') }}</p>
        <div class="flex flex-wrap gap-2">
            @foreach(['stars' => 'bx-star', 'nps' => 'bx-tachometer', 'single' => 'bx-radio-circle-marked', 'multi' => 'bx-check-square', 'yesno' => 'bx-like', 'text' => 'bx-minus', 'textarea' => 'bx-align-left'] as $type => $icon)
                <button class="btn btn-sm" name="type" value="{{ $type }}"><i class="bx {{ $icon }} text-base"></i>{{ \App\Models\SurveyQuestion::typeLabels()[$type] }}</button>
            @endforeach
        </div>
    </form>

    <details class="card pad mb-4" @if($errors->any()) open @endif>
        <summary class="cursor-pointer font-semibold">{{ __('Optionen: Dankestext, Anonymität, öffentlicher Link, Alarm') }}</summary>
        <form method="post" action="{{ route('admin.surveys.update', [$project, $survey->id]) }}" class="mt-4" data-autosave data-saved="{{ __('Gespeichert') }}">
            @csrf @method('put')
            <label class="field block"><span class="label">{{ __('Dankestext') }}</span><textarea class="input" name="thanks" rows="2" maxlength="1000">{{ $survey->thanks }}</textarea></label>
            <input type="hidden" name="anonymous" value="0">
            <label class="check mb-3"><input type="checkbox" name="anonymous" value="1" @checked($survey->anonymous) @disabled($survey->responses()->exists())><span>{{ __('Anonym: Antworten nicht mit Personen verknüpfen (nach der ersten Antwort nicht mehr änderbar)') }}</span></label>
            <input type="hidden" name="public_link" value="0">
            <label class="check mb-4"><input type="checkbox" name="public_link" value="1" @checked($survey->public_link)><span>{{ __('Öffentlichen Link aktivieren') }}</span></label>
            <label class="field block"><span class="label">{{ __('Alarm an E-Mail-Adresse') }}</span><input class="input" type="email" name="alert_email" value="{{ $survey->alert_email }}"><span class="hint block">{{ __('Leer: kein Alarm.') }}</span></label>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="field block"><span class="label">{{ __('Alarm bei höchstens so vielen Sternen') }}</span><input class="input" type="number" name="alert_stars" min="1" max="5" value="{{ $survey->alert_stars }}" required></label>
                <label class="field block"><span class="label">{{ __('Alarm bei höchstens diesem Skalenwert') }}</span><input class="input" type="number" name="alert_nps" min="0" max="10" value="{{ $survey->alert_nps }}" required></label>
            </div>
            <div class="flex items-center justify-end gap-3"><span class="hint" data-state role="status"></span><button class="btn btn-sm" data-save>{{ __('Speichern') }}</button></div>
        </form>
    </details>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="post" action="{{ route('admin.surveys.destroy', [$project, $survey->id]) }}" data-confirm="{{ __('Umfrage mit allen Antworten und Einladungen löschen?') }}">
            @csrf @method('delete')<button class="btn btn-danger">{{ __('Umfrage löschen') }}</button>
        </form>
        <a class="btn btn-primary" href="{{ route('admin.surveys.invitations', [$project, $survey->id]) }}">{{ __('Weiter zum Versenden') }}<i class="bx bx-right-arrow-alt"></i></a>
    </div>
</x-admin>
