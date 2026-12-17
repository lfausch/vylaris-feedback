@extends('survey.layout')
@section('content')
    @if($preview ?? false)<p class="card pad mb-4 border-amber-500/60 text-center text-sm" role="status">{{ __('Vorschau: Antworten werden nicht gespeichert.') }}</p>@endif
    @if($state === 'done')
        <div class="card pad text-center" role="status"><i class="bx bx-check-circle text-5xl text-emerald-500" aria-hidden="true"></i><p class="mt-3 whitespace-pre-line">{{ $survey->thanks ?: __('Vielen Dank für Ihre Rückmeldung!') }}</p></div>
    @elseif($state === 'closed')
        <div class="card pad text-center muted">{{ __('Diese Umfrage ist abgeschlossen.') }}</div>
    @else
        @if($survey->description)<p class="card pad mb-4 whitespace-pre-line">{{ $survey->description }}</p>@endif
        <p class="hint mb-4">{{ $survey->anonymous ? __('Diese Umfrage ist anonym: Ihre Antworten werden nicht mit Ihrer Person verknüpft.') : __('Ihre Antworten werden zusammen mit Ihrem Namen und Ihrer E-Mail-Adresse gespeichert, sofern Sie eingeladen wurden.') }}</p>
        <x-flash />
        <form method="post" action="{{ $action }}" data-survey>
            @csrf
            <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
            @foreach($survey->questions as $q)
                @php $name = 'q'.$q->id; $old = old($name); @endphp
                <fieldset class="card pad mb-4" data-question="{{ $q->id }}" @if($q->condition_question_id) data-condition="{{ json_encode(['question' => (string) $q->condition_question_id, 'op' => $q->condition_op, 'value' => $q->condition_value]) }}" @endif>
                    <legend class="sr-only">{{ $q->label }}</legend>
                    <p class="h2" aria-hidden="true">{{ $q->label }}@if($q->required) <span class="text-red-500">*</span>@endif</p>
                    @if($q->help)<p class="hint">{{ $q->help }}</p>@endif
                    <div class="mt-3">
                        @switch($q->type)
                            @case('stars')
                                <div class="stars">
                                    @foreach(range(5, 1) as $i)
                                        <input class="sr-only" type="radio" id="{{ $name.'-'.$i }}" name="{{ $name }}" value="{{ $i }}" @checked((string) $old === (string) $i) @required($q->required)>
                                        <label for="{{ $name.'-'.$i }}" title="{{ $i }}"><i class="bx bx-star" aria-hidden="true"></i><i class="bx bxs-star" aria-hidden="true"></i><span class="sr-only">{{ $i }}</span></label>
                                    @endforeach
                                </div>
                                @break
                            @case('nps')
                                <div class="scale flex flex-wrap gap-1.5">
                                    @foreach(range(0, 10) as $i)<label><input class="sr-only" type="radio" name="{{ $name }}" value="{{ $i }}" @checked($old !== null && (string) $old === (string) $i) @required($q->required)><span>{{ $i }}</span></label>@endforeach
                                </div>
                                @break
                            @case('text')
                                <input class="input" type="text" name="{{ $name }}" maxlength="255" value="{{ $old }}" aria-label="{{ $q->label }}" @required($q->required)>
                                @break
                            @case('textarea')
                                <textarea class="input" name="{{ $name }}" maxlength="5000" rows="4" aria-label="{{ $q->label }}" @required($q->required)>{{ $old }}</textarea>
                                @break
                            @default
                                @foreach($q->choices() as $value => $text)
                                    <label class="check mb-2"><input type="{{ $q->type === 'multi' ? 'checkbox' : 'radio' }}" name="{{ $name }}{{ $q->type === 'multi' ? '[]' : '' }}" value="{{ $value }}"
                                        @checked(in_array((string) $value, array_map('strval', (array) $old), true)) @required($q->required && $q->type !== 'multi')><span>{{ $text }}</span></label>
                                @endforeach
                        @endswitch
                    </div>
                </fieldset>
            @endforeach
            <button class="btn btn-primary w-full sm:w-auto" @disabled($preview ?? false)>{{ __('Antworten absenden') }}</button>
        </form>
    @endif
@endsection
