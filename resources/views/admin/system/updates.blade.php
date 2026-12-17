<x-admin :title="__('Updates')">
    <div class="card pad mb-5">
        <p>{{ __('Installierte Version') }}: <strong>{{ $current }}</strong></p>
        @if($release)
            <p class="mt-2">{{ __('Version :version ist verfügbar.', ['version' => $release['version']]) }}</p>
            <div class="prose mt-2 !text-sm">{{ \App\Support\Markdown::render($release['notes']) }}</div>
            <form method="post" action="{{ route('admin.system.updates.run', 'install') }}" class="mt-3" data-confirm="{{ __('Update jetzt installieren? Die Seite ist währenddessen kurz im Wartungsmodus.') }}">@csrf<button class="btn btn-primary">{{ __('Installieren') }}</button></form>
        @endif
        <div class="mt-3 flex gap-2">
            <form method="post" action="{{ route('admin.system.updates.run', 'check') }}">@csrf<button class="btn">{{ __('Nach Updates suchen') }}</button></form>
            <form method="post" action="{{ route('admin.system.updates.run', 'migrate') }}">@csrf<button class="btn">{{ __('Datenbank aktualisieren') }}</button></form>
        </div>
    </div>
    <form method="post" action="{{ route('admin.system.updates.run', 'settings') }}" class="card pad">
        @csrf
        <x-field name="channel" :label="__('Update-Kanal')" :value="$channel" :options="['stable' => 'Stable', 'beta' => 'Beta']"
            :hint="__('Stable bietet nur stabile Versionen an. Beta bietet Vorabversionen und alle Stable-Updates an.')" />
        <x-field name="token" type="password" :label="__('GitHub-Token (nur bei privatem Repository)')" autocomplete="off" />
        <p class="hint mb-3">{{ __('Quelle') }}: github.com/{{ \App\Services\Updater::REPOSITORY }}</p>
        <button class="btn">{{ __('Speichern') }}</button>
    </form>
</x-admin>
