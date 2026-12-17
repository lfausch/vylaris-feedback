{{-- Eine Frage als direkt bearbeitbare Karte. --}}
@php
    $parents = $survey->questions->filter(fn ($p) => $p->choices() && $p->position < $q->position);
    $choice = in_array($q->type, ['single', 'multi'], true);
    $icons = ['up' => ['bx-up-arrow-alt', __('Nach oben'), $first], 'down' => ['bx-down-arrow-alt', __('Nach unten'), $last]];
@endphp
<section class="card pad mb-4 scroll-mt-4" id="q{{ $q->id }}">
    <form method="post" action="{{ route('admin.surveys.questions.update', [$project, $survey->id, $q->id]) }}" data-autosave data-saved="{{ __('Gespeichert') }}" data-question-editor>
        @csrf @method('put')
        <div class="flex flex-wrap gap-2">
            <span class="pt-2 text-sm font-bold text-muted">{{ $number }}.</span>
            <input class="input min-w-52 flex-1 font-semibold" name="label" value="{{ $q->label }}" maxlength="255" aria-label="{{ __('Frage') }}" required>
            <select class="input !w-auto" name="type" aria-label="{{ __('Antworttyp') }}">@foreach(\App\Models\SurveyQuestion::typeLabels() as $key => $text)<option value="{{ $key }}" @selected($q->type === $key)>{{ $text }}</option>@endforeach</select>
        </div>

        <div class="mt-3 pl-6">
            <div data-options @if(! $choice) hidden @endif>
                <div data-list>
                    @foreach($q->options ?? ['', ''] as $option)
                        <div class="mb-2 flex items-center gap-2" data-option><i class="bx bx-radio-circle text-xl text-muted" aria-hidden="true"></i><input class="input" name="options[]" value="{{ $option }}" maxlength="200" aria-label="{{ __('Antwortmöglichkeit') }}"><button type="button" class="btn btn-sm" data-remove aria-label="{{ __('Entfernen') }}"><i class="bx bx-x"></i></button></div>
                    @endforeach
                </div>
                <button type="button" class="btn btn-sm" data-add><i class="bx bx-plus"></i>{{ __('Antwort hinzufügen') }}</button>
            </div>
            @if($q->type === 'stars')<p class="text-2xl text-muted" aria-hidden="true">@for($i = 0; $i < 5; $i++)<i class="bx bx-star"></i>@endfor</p>
            @elseif($q->type === 'nps')<p class="hint">0 1 2 3 4 5 6 7 8 9 10</p>
            @elseif($q->type === 'yesno')<p class="hint">{{ __('Ja') }} / {{ __('Nein') }}</p>
            @elseif(in_array($q->type, ['text', 'textarea']))<p class="hint">{{ __('Freitextfeld') }}</p>@endif

            <details class="mt-3" @if($q->help || $q->condition_question_id) open @endif>
                <summary class="cursor-pointer text-sm text-muted">{{ __('Erklärung und Bedingung') }}</summary>
                <label class="mt-2 block"><span class="label">{{ __('Erklärung (optional)') }}</span><input class="input" name="help" value="{{ $q->help }}" maxlength="500"></label>
                @if($parents->isNotEmpty())
                    <fieldset class="mt-3" data-condition-editor>
                        <legend class="label">{{ __('Nur anzeigen, wenn (optional)') }}</legend>
                        <div class="grid gap-2 sm:grid-cols-3">
                            <select class="input" name="condition_question_id" aria-label="{{ __('Frage') }}"><option value="">{{ __('Immer anzeigen') }}</option>@foreach($parents as $p)<option value="{{ $p->id }}" data-choices="{{ json_encode(collect($p->choices())->map(fn ($text, $value) => [(string) $value, (string) $text])->values()) }}" @selected($q->condition_question_id === $p->id)>{{ \Illuminate\Support\Str::limit($p->label, 60) }}</option>@endforeach</select>
                            <select class="input" name="condition_op" aria-label="{{ __('Vergleich') }}">@foreach(['eq' => __('ist'), 'neq' => __('ist nicht'), 'lte' => __('höchstens'), 'gte' => __('mindestens')] as $key => $text)<option value="{{ $key }}" @selected($q->condition_op === $key)>{{ $text }}</option>@endforeach</select>
                            <select class="input" name="condition_value" data-value="{{ $q->condition_value }}" aria-label="{{ __('Wert') }}">@if($q->condition_value !== null)<option value="{{ $q->condition_value }}" selected>{{ $q->condition_value }}</option>@endif</select>
                        </div>
                    </fieldset>
                @endif
            </details>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-3 border-t border-line pt-3">
            <label class="check !items-center"><input class="!mt-0" type="checkbox" name="required" value="1" @checked($q->required)><span>{{ __('Pflichtfrage') }}</span></label>
            <span class="hint !mt-0 flex-1 text-right" data-state role="status"></span>
            <button class="btn btn-sm" data-save>{{ __('Speichern') }}</button>
        </div>
    </form>
    <div class="mt-2 flex justify-end gap-2">
        @foreach($icons as $direction => [$icon, $label, $disabled])
            <form method="post" action="{{ route('admin.surveys.questions.move', [$project, $survey->id, $q->id]) }}">@csrf<input type="hidden" name="direction" value="{{ $direction }}"><button class="btn btn-sm" aria-label="{{ $label }}" title="{{ $label }}" @disabled($disabled)><i class="bx {{ $icon }}"></i></button></form>
        @endforeach
        <form method="post" action="{{ route('admin.surveys.questions.duplicate', [$project, $survey->id, $q->id]) }}">@csrf<button class="btn btn-sm" aria-label="{{ __('Duplizieren') }}" title="{{ __('Duplizieren') }}"><i class="bx bx-copy"></i></button></form>
        <form method="post" action="{{ route('admin.surveys.questions.destroy', [$project, $survey->id, $q->id]) }}" data-confirm="{{ __('Frage löschen?') }}">@csrf @method('delete')<button class="btn btn-sm btn-danger" aria-label="{{ __('Löschen') }}" title="{{ __('Löschen') }}"><i class="bx bx-trash"></i></button></form>
    </div>
</section>
