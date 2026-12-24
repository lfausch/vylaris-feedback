<x-admin :title="__('Systemstatus')">
    <div class="card mb-5"><table class="table"><tbody>@foreach($checks as $k => $v)<tr><td class="muted">{{ $k }}</td><td class="font-semibold">{{ $v }}</td></tr>@endforeach</tbody></table></div>
    <div class="card pad text-sm">
        <h2 class="h2 mb-2">{{ __('Cron einrichten') }}</h2>
        <p>{{ __('Variante 1 – Befehl jede Minute:') }}</p><div class="mb-3 flex items-start gap-2"><code class="block min-w-0 flex-1 break-all rounded-lg bg-raised p-2">* * * * * php {{ $php }} schedule:run</code><button type="button" class="btn btn-sm" data-copy-code><i class="bx bx-copy" aria-hidden="true"></i>{{ __('Kopieren') }}</button></div>
        @if($cronUrl)<p>{{ __('Variante 2 – URL jede Minute aufrufen (Plesk: «URL abrufen»):') }}</p><div class="flex items-start gap-2"><code class="block min-w-0 flex-1 break-all rounded-lg bg-raised p-2 select-all">{{ $cronUrl }}</code><button type="button" class="btn btn-sm" data-copy-code><i class="bx bx-copy" aria-hidden="true"></i>{{ __('Kopieren') }}</button></div>@endif
    </div>
</x-admin>
