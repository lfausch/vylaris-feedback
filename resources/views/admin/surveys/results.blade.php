<x-admin :title="$survey->title">
    @include('admin.surveys.tabs')
    @php
        $stars = collect($summary)->first(fn ($r) => $r['question']->type === 'stars' && $r['average'] !== null);
        $nps = collect($summary)->first(fn ($r) => $r['question']->type === 'nps' && $r['nps'] !== null);
    @endphp
    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat :label="__('Antworten')" :value="$stats['answered']" icon="bx-check-circle" />
        <x-stat :label="__('Rücklaufquote')" :value="$stats['sent'] ? min(100, round($stats['replied'] / $stats['sent'] * 100)).' %' : '–'" icon="bx-mail-send" />
        <x-stat :label="__('Sterne im Schnitt')" :value="$stars['average'] ?? '–'" icon="bx-star" />
        <x-stat :label="__('Schlechte Bewertungen')" :value="$stats['low']" icon="bx-error" />
    </div>
    <div class="mb-4 flex justify-end gap-2">
        <a class="btn btn-sm" href="{{ route('admin.surveys.export', [$survey->id, 'xlsx']) }}"><i class="bx bx-download"></i>Excel</a>
        <a class="btn btn-sm" href="{{ route('admin.surveys.export', [$survey->id, 'csv']) }}"><i class="bx bx-download"></i>CSV</a>
    </div>
    @foreach($summary as $row)
        @php
            $q = $row['question'];
            $bars = collect($row['bars']);
            // Die Skala 0 bis 10 wird in die drei üblichen Gruppen zusammengefasst.
            if ($q->type === 'nps') {
                $sum = fn (int $from, int $to) => collect(range($from, $to))->sum(fn ($i) => $bars[(string) $i]['count'] ?? 0);
                $bars = collect([
                    __('Kritiker (0 bis 6)') => ['count' => $sum(0, 6), 'color' => '#ef4444'],
                    __('Passive (7 und 8)') => ['count' => $sum(7, 8), 'color' => '#f59e0b'],
                    __('Fürsprecher (9 und 10)') => ['count' => $sum(9, 10), 'color' => '#10b981'],
                ]);
            }
            if ($q->type === 'stars') {
                $bars = $bars->mapWithKeys(fn ($bar, $label) => [((int) $label === 1 ? __(':count Stern', ['count' => $label]) : __(':count Sterne', ['count' => $label])) => $bar])->reverse();
            }
            $total = max(1, $row['count']);
        @endphp
        <section class="card pad mb-3">
            <div class="mb-3 flex flex-wrap items-baseline gap-2">
                <h2 class="h2 flex-1">{{ $q->label }}</h2>
                <span class="hint">{{ __(':count Antworten', ['count' => $row['count']]) }}@if($row['average'] !== null) · {{ __('Durchschnitt: :value', ['value' => $row['average']]) }}@endif @if($row['nps'] !== null) · NPS {{ $row['nps'] }}@endif</span>
            </div>
            @if($q->choices())
                @foreach($bars as $label => $bar)
                    <div class="mb-2 grid grid-cols-[minmax(6rem,12rem)_1fr_4.5rem] items-center gap-3 text-sm">
                        <span class="truncate" title="{{ $label }}">{{ $label }}</span>
                        <span class="h-2 rounded-full bg-raised"><span class="block h-2 rounded-full" style="width: {{ round($bar['count'] / $total * 100) }}%; background: {{ $bar['color'] }}"></span></span>
                        <span class="muted text-right">{{ $bar['count'] }} · {{ round($bar['count'] / $total * 100) }} %</span>
                    </div>
                @endforeach
            @else
                <div class="max-h-64 overflow-y-auto">@forelse($row['texts'] as $text)<p class="mb-2 rounded-xl bg-raised p-2 text-sm whitespace-pre-line">{{ $text }}</p>@empty<p class="muted text-sm">{{ __('Keine Daten.') }}</p>@endforelse</div>
            @endif
        </section>
    @endforeach
    <h2 class="h2 mt-6 mb-2">{{ __('Einzelne Antworten') }}</h2>
    @forelse($responses as $r)
        <details class="card mb-2 p-3 {{ $r->low ? 'border-red-500/50' : '' }}">
            <summary class="cursor-pointer">@if($survey->anonymous){{ $r->created_at->timezone('Europe/Zurich')->format('d.m.Y') }}@else<x-time :at="$r->created_at" />@endif · {{ $survey->anonymous || ! $r->invitation ? __('Anonym') : ($r->invitation->name ?: $r->invitation->email) }}@if($r->low) <i class="bx bx-error text-red-500" aria-hidden="true"></i><span class="sr-only">{{ __('Schlechte Bewertungen') }}</span>@endif</summary>
            <dl class="mt-3 text-sm">
                @foreach($survey->questions as $q)@if(isset($r->answers[$q->id]))<dt class="font-semibold">{{ $q->label }}</dt><dd class="mb-2 whitespace-pre-line">{{ \App\Services\Surveys::display($q, $r->answers[$q->id]) }}</dd>@endif @endforeach
            </dl>
            <form method="post" action="{{ route('admin.surveys.responses.destroy', [$survey->id, $r->id]) }}" data-confirm="{{ __('Antwort löschen?') }}">@csrf @method('delete')<button class="btn btn-sm btn-danger">{{ __('Löschen') }}</button></form>
        </details>
    @empty
        <x-empty icon="bx-poll" :title="__('Noch keine Antworten')">
            {{ __('Sobald jemand die Umfrage ausfüllt, erscheinen hier Auswertung und einzelne Antworten.') }}
            <x-slot:action><a class="btn btn-primary" href="{{ route('admin.surveys.invitations', $survey->id) }}"><i class="bx bx-mail-send" aria-hidden="true"></i>{{ __('Umfrage versenden') }}</a></x-slot:action>
        </x-empty>
    @endforelse
    <x-pagination :paginator="$responses" />
</x-admin>
