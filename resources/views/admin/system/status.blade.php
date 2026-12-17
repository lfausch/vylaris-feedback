<x-admin :title="__('Systemstatus')">
    <div class="card mb-5"><table class="table"><tbody>@foreach($checks as $k => $v)<tr><td class="muted">{{ $k }}</td><td class="font-semibold">{{ $v }}</td></tr>@endforeach</tbody></table></div>
    <div class="card pad text-sm">
        <h2 class="h2 mb-2">{{ __('Cron einrichten') }}</h2>
        <p>{{ __('Variante 1 – Befehl jede Minute:') }}</p><code class="mb-3 block break-all rounded-lg bg-raised p-2">* * * * * php {{ $php }} schedule:run</code>
        @if($cronUrl)<p>{{ __('Variante 2 – URL jede Minute aufrufen (Plesk: «URL abrufen»):') }}</p><code class="block break-all rounded-lg bg-raised p-2 select-all">{{ $cronUrl }}</code>@endif
    </div>
</x-admin>
