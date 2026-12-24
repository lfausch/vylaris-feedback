<x-admin :title="__('Protokoll')">
    <div class="card overflow-x-auto">
        <table class="table"><thead><tr><th>{{ __('Zeit') }}</th><th>{{ __('Person') }}</th><th>{{ __('Aktion') }}</th><th>{{ __('Gegenstand') }}</th><th>{{ __('Details') }}</th></tr></thead><tbody>
            @forelse($logs as $log)
                <tr><td class="whitespace-nowrap"><x-time :at="$log->created_at" /></td><td>{{ $log->user?->name ?? __('System') }}</td><td><span class="muted">{{ \App\Support\Labels::audit($log->action) }}</span></td><td>{{ $log->subject }}</td><td class="text-xs muted">{{ $log->meta ? collect($log->meta)->map(fn ($v, $k) => "$k: $v")->implode(', ') : '' }}</td></tr>
            @empty
                <tr><td colspan="5"><x-empty icon="bx-list-check" class="border-0 !py-8" :title="__('Noch keine Einträge')">{{ __('Änderungen an Umfragen, Benutzern und Einstellungen erscheinen hier.') }}</x-empty></td></tr>
            @endforelse
        </tbody></table>
    </div>
    {{ $logs->links() }}
</x-admin>
