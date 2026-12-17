<x-admin :title="$project ? __('Protokoll') : __('Audit-Log')" :project="$project">
    <div class="card overflow-x-auto">
        <table class="table"><thead><tr><th>{{ __('Zeit') }}</th><th>{{ __('Person') }}</th><th>{{ __('Aktion') }}</th><th>{{ __('Gegenstand') }}</th><th>{{ __('Details') }}</th></tr></thead><tbody>
            @forelse($logs as $log)
                <tr><td class="whitespace-nowrap">{{ $log->created_at->format('d.m.Y H:i') }}</td><td>{{ $log->user?->name ?? __('System') }}</td><td><span class="muted">{{ \App\Support\Labels::audit($log->action) }}</span></td><td>{{ $log->subject }}@unless($project)<div class="hint">{{ $log->project?->name }}</div>@endunless</td><td class="text-xs muted">{{ $log->meta ? collect($log->meta)->map(fn ($v, $k) => "$k: $v")->implode(', ') : '' }}</td></tr>
            @empty
                <tr><td colspan="5" class="muted">{{ __('Keine Einträge.') }}</td></tr>
            @endforelse
        </tbody></table>
    </div>
    {{ $logs->links() }}
</x-admin>
