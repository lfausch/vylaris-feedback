<x-admin :title="__('Dashboard')">
    <div class="grid gap-3 sm:grid-cols-4">
        <x-stat :label="__('Aktive Umfragen')" :value="$stats['surveys']" icon="bx-poll" />
        <x-stat :label="__('Einladungen (30 Tage)')" :value="$stats['invited']" icon="bx-envelope" />
        <x-stat :label="__('Antworten (30 Tage)')" :value="$stats['answered']" icon="bx-check-circle" />
        <x-stat :label="__('Schlechte Bewertungen (30 Tage)')" :value="$stats['low']" icon="bx-error" />
    </div>
    <div class="mt-4 grid gap-4 md:grid-cols-2">
        <div class="card pad">
            <h2 class="h2 mb-3">{{ __('Projekte') }}</h2>
            @forelse($projects as $p)
                <a class="navlink" href="{{ route('admin.surveys', $p) }}"><span class="dot" style="background: {{ $p->accent }}"></span><span class="flex-1">{{ $p->name }}</span><span class="text-xs">{{ $p->surveys_count }}</span></a>
            @empty
                <p class="muted text-sm">{{ __('Noch keine Projekte.') }} <a class="link" href="{{ route('admin.organizations') }}">{{ __('Projekt anlegen') }}</a></p>
            @endforelse
        </div>
        <div class="card pad">
            <h2 class="h2 mb-3">{{ __('Aktuelle Aktivitäten') }}</h2>
            @forelse($activity as $log)
                <div class="mb-2 text-sm"><span class="font-medium">{{ $log->user?->name ?? __('System') }}</span> · <span class="muted">{{ \App\Support\Labels::audit($log->action) }}</span> {{ $log->subject }}<div class="hint">{{ $log->project?->name }} · {{ $log->created_at->diffForHumans() }}</div></div>
            @empty
                <p class="muted text-sm">{{ __('Noch keine Aktivitäten.') }}</p>
            @endforelse
        </div>
    </div>
</x-admin>
