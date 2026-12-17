{{-- Felder einer Frage; $q ist null beim Anlegen. --}}
@php
    $parents = $survey->questions->filter(fn ($p) => $p->choices() && (! $q || $p->position < $q->position));
    $v = fn (string $key) => $q?->{$key};
@endphp
<label class="field block"><span class="label">{{ __('Frage') }}</span><input class="input" name="label" value="{{ $v('label') }}" maxlength="255" required></label>
<label class="field block"><span class="label">{{ __('Antworttyp') }}</span><select class="input" name="type">@foreach(\App\Models\SurveyQuestion::typeLabels() as $key => $text)<option value="{{ $key }}" @selected($v('type') === $key)>{{ $text }}</option>@endforeach</select></label>
<label class="field block"><span class="label">{{ __('Antwortmöglichkeiten') }}</span><textarea class="input" name="options" rows="3">{{ implode("\n", $v('options') ?? []) }}</textarea><span class="hint block">{{ __('Nur bei Auswahlfragen, eine pro Zeile.') }}</span></label>
<label class="field block"><span class="label">{{ __('Erklärung (optional)') }}</span><input class="input" name="help" value="{{ $v('help') }}" maxlength="500"></label>
<label class="check mb-4"><input type="checkbox" name="required" value="1" @checked($v('required'))><span>{{ __('Pflichtfrage') }}</span></label>
@if($parents->isNotEmpty())
    <fieldset class="field">
        <legend class="label">{{ __('Nur anzeigen, wenn (optional)') }}</legend>
        <div class="grid gap-2 sm:grid-cols-3">
            <select class="input" name="condition_question_id" aria-label="{{ __('Frage') }}"><option value="">{{ __('Immer anzeigen') }}</option>@foreach($parents as $p)<option value="{{ $p->id }}" @selected($v('condition_question_id') === $p->id)>{{ \Illuminate\Support\Str::limit($p->label, 60) }}</option>@endforeach</select>
            <select class="input" name="condition_op" aria-label="{{ __('Vergleich') }}">@foreach(['eq' => __('ist'), 'neq' => __('ist nicht'), 'lte' => __('höchstens'), 'gte' => __('mindestens')] as $key => $text)<option value="{{ $key }}" @selected($v('condition_op') === $key)>{{ $text }}</option>@endforeach</select>
            <input class="input" name="condition_value" value="{{ $v('condition_value') === 'yes' ? __('Ja') : ($v('condition_value') === 'no' ? __('Nein') : $v('condition_value')) }}" aria-label="{{ __('Wert') }}" placeholder="{{ __('Wert, z. B. 3 oder Ja') }}">
        </div>
    </fieldset>
@endif
