@props(['stats'])
<div class="grid grid-cols-2 gap-3 md:grid-cols-4">
    <x-stat :label="__('Beiträge gesamt')" :value="$stats['total']" icon="bx-bulb" />
    <x-stat :label="__('Neu im Zeitraum')" :value="$stats['new']" icon="bx-plus-circle" />
    <x-stat :label="__('Stimmen')" :value="$stats['votes']" icon="bx-up-arrow-circle" />
    <x-stat :label="__('Kommentare')" :value="$stats['comments']" icon="bx-comment" />
    <x-stat :label="__('Aktive Benutzer')" :value="$stats['active_users']" icon="bx-group" />
    <x-stat :label="__('Erledigt')" :value="$stats['done']" icon="bx-check-circle" />
    <x-stat :label="__('Ø Bearbeitung (Tage)')" :value="$stats['avg_days'] ?? '–'" icon="bx-time" />
    <x-stat :label="__('Veröffentlichungen')" :value="$stats['releases']" icon="bx-news" />
</div>
<div class="card pad mt-4">
    <h2 class="h2 mb-3">{{ __('Neue Vorschläge pro Zeitraum') }}</h2>
    @php $max = max(1, $stats['series']->max()); @endphp
    <div class="flex h-32 items-end gap-px" role="img" aria-label="{{ __('Neue Vorschläge pro Zeitraum') }}: {{ $stats['new'] }}">
        @foreach($stats['series'] as $label => $count)<div class="flex-1 rounded-t bg-accent/80 hover:bg-accent" style="height: {{ max(2, round($count / $max * 100)) }}%" title="{{ $label }}: {{ $count }}"></div>@endforeach
    </div>
    <div class="mt-1 flex justify-between text-xs muted"><span>{{ $stats['series']->keys()->first() }}</span><span>{{ $stats['series']->keys()->last() }}</span></div>
</div>
<div class="mt-4 grid gap-4 md:grid-cols-2">
    <x-distribution :title="__('Statusverteilung')" :data="$stats['statuses']" />
    <x-distribution :title="__('Häufigste Kategorien')" :data="$stats['categories']" />
</div>
<div class="card mt-4">
    <h2 class="h2 p-5 pb-2">{{ __('Beliebteste Vorschläge') }}</h2>
    <table class="table"><tbody>
        @forelse($stats['top'] as $f)
            <tr><td class="w-12 font-bold">{{ $f->votes_count }}</td><td><a class="link" href="{{ route('admin.feedback.show', [$f->project, $f->number]) }}">{{ $f->title }}</a><div class="hint">{{ $f->project->name }}</div></td><td><x-badge :color="$f->status->color">{{ $f->status->name }}</x-badge></td></tr>
        @empty
            <tr><td class="muted">{{ __('Keine Daten.') }}</td></tr>
        @endforelse
    </tbody></table>
</div>
