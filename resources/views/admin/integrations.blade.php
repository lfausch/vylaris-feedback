<x-admin :title="__('Integrationen')" :project="$project">
    <section class="card pad mb-6">
        <h2 class="h2 mb-3"><i class="bx bx-transfer"></i> {{ __('Webhooks') }}</h2>
        <p class="hint mb-4">{{ __('Signatur im Header X-VF-Signature: HMAC-SHA256 über «Zeitstempel.Inhalt».') }}</p>
        @foreach($webhooks->concat([null]) as $hook)
            <div class="mb-4 rounded-xl border border-line p-4">
                <form method="post" action="{{ $hook ? route('admin.webhooks.update', [$project, $hook->id]) : route('admin.webhooks.store', $project) }}">
                    @csrf @if($hook) @method('put') @endif
                    <label class="label">{{ $hook ? __('Ziel-URL') : __('Neuer Webhook') }}<input class="input mt-1" type="url" name="url" value="{{ $hook?->url }}" required></label>
                    <div class="my-2 grid gap-1 sm:grid-cols-4">@foreach($events as $event)<label class="check"><input type="checkbox" name="events[]" value="{{ $event }}" @checked($hook ? in_array($event, $hook->events) : true)>{{ $event }}</label>@endforeach</div>
                    <label class="check mb-2"><input type="checkbox" name="active" value="1" @checked($hook?->active ?? true)>{{ __('Aktiv') }}</label>
                    <button class="btn btn-sm">{{ $hook ? __('Speichern') : __('Hinzufügen') }}</button>
                </form>
                @if($hook)
                    <div class="mt-2 flex gap-2">
                        <form method="post" action="{{ route('admin.webhooks.test', [$project, $hook->id]) }}">@csrf<button class="btn btn-sm">{{ __('Test senden') }}</button></form>
                        <form method="post" action="{{ route('admin.webhooks.destroy', [$project, $hook->id]) }}" data-confirm="{{ __('Webhook löschen?') }}">@csrf @method('delete')<button class="btn btn-sm btn-danger">{{ __('Löschen') }}</button></form>
                    </div>
                    @if($hook->deliveries->isNotEmpty())
                        <details class="mt-2 text-xs"><summary class="cursor-pointer muted">{{ __('Zustellprotokoll') }}</summary>
                            <table class="table">@foreach($hook->deliveries->take(20) as $d)<tr><td>{{ $d->created_at->format('d.m. H:i') }}</td><td>{{ $d->event }}</td><td><x-badge :color="['ok' => '#22c55e', 'failed' => '#ef4444'][$d->status] ?? '#f59e0b'">{{ $d->response_code ?? $d->status }}</x-badge></td><td>{{ __(':n Versuche', ['n' => $d->attempts]) }}</td><td class="muted">{{ \Illuminate\Support\Str::limit($d->response, 80) }}</td></tr>@endforeach</table>
                        </details>
                    @endif
                @endif
            </div>
        @endforeach
    </section>
    <section class="card pad mb-6">
        <h2 class="h2 mb-3"><i class="bx bxl-github"></i> GitHub</h2>
        <form method="post" action="{{ route('admin.github', $project) }}">
            @csrf @method('put')
            <x-field name="repo" :label="__('Repository (besitzer/name)')" :value="$github?->config['repo']" required />
            <x-field name="token" type="password" :label="__('Zugriffstoken')" autocomplete="off" :hint="$github ? __('Gespeichert. Leer lassen, um es zu behalten.') : __('Fine-grained Token mit Lese- und Schreibrecht für Issues.')" />
            <x-field name="closed_status_id" :label="__('Status, wenn Issue oder Pull Request abgeschlossen wird')" :value="$github?->config['closed_status_id'] ?? ''" :options="['' => __('Nicht ändern')] + $project->statuses->pluck('name', 'id')->all()" />
            <x-field name="reopened_status_id" :label="__('Status, wenn wieder geöffnet')" :value="$github?->config['reopened_status_id'] ?? ''" :options="['' => __('Nicht ändern')] + $project->statuses->pluck('name', 'id')->all()" />
            <button class="btn btn-primary">{{ __('Speichern') }}</button>
        </form>
        @if($github)
            <div class="mt-4 text-sm"><p>{{ __('Webhook in GitHub eintragen (Ereignisse Issues und Pull requests):') }}</p><code class="block break-all rounded-lg bg-raised p-2">{{ route('hooks.github', $project) }}</code><p class="mt-2">{{ __('Secret') }}:</p><code class="block break-all rounded-lg bg-raised p-2 select-all">{{ $github->config['webhook_secret'] }}</code></div>
            <form method="post" action="{{ route('admin.github.destroy', $project) }}" class="mt-3">@csrf @method('delete')<button class="btn btn-sm btn-danger">{{ __('Verbindung entfernen') }}</button></form>
        @endif
    </section>
    <section class="card pad">
        <h2 class="h2 mb-3"><i class="bx bx-key"></i> {{ __('API-Schlüssel') }}</h2>
        <p class="hint mb-3">{{ __('Basisadresse') }}: <code>{{ url('api/v1/projects/'.$project->slug) }}</code></p>
        @foreach($tokens as $t)
            <div class="mb-2 flex items-center gap-3 text-sm"><span class="flex-1">{{ $t->name }} <span class="hint">{{ $t->user->name }} · {{ $t->can_write ? __('Lesen und Schreiben') : __('Nur Lesen') }} · {{ $t->last_used_at?->diffForHumans() ?? __('nie benutzt') }}</span></span>
                <form method="post" action="{{ route('admin.tokens.destroy', [$project, $t->id]) }}" data-confirm="{{ __('Schlüssel widerrufen?') }}">@csrf @method('delete')<button class="btn btn-sm btn-danger">{{ __('Widerrufen') }}</button></form></div>
        @endforeach
        <form method="post" action="{{ route('admin.tokens.store', $project) }}" class="mt-3 flex flex-wrap items-end gap-3">
            @csrf<div class="flex-1"><x-field name="name" :label="__('Bezeichnung')" required /></div>
            <label class="check mb-6"><input type="checkbox" name="can_write" value="1">{{ __('Schreibzugriff') }}</label>
            <button class="btn mb-4">{{ __('Erzeugen') }}</button>
        </form>
    </section>
</x-admin>
