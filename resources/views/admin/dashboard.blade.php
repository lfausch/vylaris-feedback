<x-admin :title="__('Dashboard')">
    <x-stats :stats="$stats" />
    <div class="mt-4 grid gap-4 md:grid-cols-2">
        <div class="card pad">
            <h2 class="h2 mb-3">{{ __('Projekte') }}</h2>
            @forelse($projects as $p)
                <a class="navlink" href="{{ route('admin.project', $p) }}"><span class="dot" style="background: {{ $p->accent }}"></span><span class="flex-1">{{ $p->name }}</span><span class="text-xs">{{ $p->feedback_count }}</span>@if($p->reports_count)<x-badge color="#ef4444">{{ $p->reports_count }}</x-badge>@endif</a>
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
