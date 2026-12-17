<x-admin :title="$survey->title" :project="$project">
    @include('admin.surveys.tabs')
    <div class="mb-4 grid gap-3 sm:grid-cols-4">
        <x-stat :label="__('Eingeladen')" :value="$stats['invited']" icon="bx-envelope" />
        <x-stat :label="__('Verschickt')" :value="$stats['sent']" icon="bx-mail-send" />
        <x-stat :label="__('Antworten')" :value="$stats['answered']" icon="bx-check-circle" />
        <x-stat :label="__('Schlechte Bewertungen')" :value="$stats['low']" icon="bx-error" />
    </div>
    <div class="mb-4 flex gap-2">
        <a class="btn btn-sm" href="{{ route('admin.surveys.export', [$project, $survey->id, 'xlsx']) }}"><i class="bx bx-download"></i>Excel</a>
        <a class="btn btn-sm" href="{{ route('admin.surveys.export', [$project, $survey->id, 'csv']) }}"><i class="bx bx-download"></i>CSV</a>
    </div>
    <div class="mb-6 grid gap-4 lg:grid-cols-2">
        @foreach($summary as $row)
            @if($row['question']->choices())
                <div>
                    <x-distribution :title="$row['question']->label" :data="collect($row['bars'])" />
                    @if($row['average'] !== null)<p class="hint px-2">{{ __('Durchschnitt: :value', ['value' => $row['average']]) }}@if($row['nps'] !== null) · NPS {{ $row['nps'] }}@endif</p>@endif
                </div>
            @else
                <div class="card pad"><h2 class="h2 mb-3">{{ $row['question']->label }}</h2>
                    <div class="max-h-64 overflow-y-auto">@forelse($row['texts'] as $text)<p class="mb-2 rounded-xl bg-raised p-2 text-sm whitespace-pre-line">{{ $text }}</p>@empty<p class="muted text-sm">{{ __('Keine Daten.') }}</p>@endforelse</div>
                </div>
            @endif
        @endforeach
    </div>
    <h2 class="h2 mb-2">{{ __('Einzelne Antworten') }}</h2>
    @forelse($responses as $r)
        <details class="card mb-2 p-3 {{ $r->low ? 'border-red-500/50' : '' }}">
            <summary class="cursor-pointer">{{ $r->created_at->timezone('Europe/Zurich')->format($survey->anonymous ? 'd.m.Y' : 'd.m.Y H:i') }} · {{ $survey->anonymous || ! $r->invitation ? __('Anonym') : ($r->invitation->name ?: $r->invitation->email) }}@if($r->low) <i class="bx bx-error text-red-500" aria-hidden="true"></i><span class="sr-only">{{ __('Schlechte Bewertungen') }}</span>@endif</summary>
            <dl class="mt-3 text-sm">
                @foreach($survey->questions as $q)@if(isset($r->answers[$q->id]))<dt class="font-semibold">{{ $q->label }}</dt><dd class="mb-2 whitespace-pre-line">{{ \App\Services\Surveys::display($q, $r->answers[$q->id]) }}</dd>@endif @endforeach
            </dl>
            @if(\App\Support\Access::can(auth()->user(), $project, 'surveys.manage'))<form method="post" action="{{ route('admin.surveys.responses.destroy', [$project, $survey->id, $r->id]) }}" data-confirm="{{ __('Antwort löschen?') }}">@csrf @method('delete')<button class="btn btn-sm btn-danger">{{ __('Löschen') }}</button></form>@endif
        </details>
    @empty
        <div class="empty"><i class="bx bx-poll"></i>{{ __('Noch keine Antworten.') }}</div>
    @endforelse
    <x-pagination :paginator="$responses" />
</x-admin>
