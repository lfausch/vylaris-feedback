<x-layout :title="__('Mein Konto')">
    <div class="mx-auto max-w-2xl space-y-6">
        <h1 class="h1">{{ __('Mein Konto') }}</h1>
        <form method="post" action="{{ route('account.update') }}" enctype="multipart/form-data" class="card pad">
            @csrf
            <h2 class="h2 mb-4">{{ __('Profil') }}</h2>
            <div class="mb-4 flex items-center gap-3"><x-avatar :user="$user" size="size-14" /><span class="muted text-sm">{{ $user->email }}</span></div>
            <x-field name="name" :label="__('Name')" :value="$user->name" required />
            <x-field name="username" :label="__('Benutzername (für Erwähnungen)')" :value="$user->username" required />
            <x-field name="locale" :label="__('Sprache')" :value="$user->locale ?? app()->getLocale()" :options="$locales" />
            <x-field name="avatar" type="file" :label="__('Profilbild')" accept="image/png,image/jpeg,image/gif,image/webp" />
            <button class="btn btn-primary">{{ __('Speichern') }}</button>
        </form>
        <form method="post" action="{{ route('account.preferences') }}" class="card">
            @csrf
            <h2 class="h2 p-5">{{ __('Benachrichtigungen') }}</h2>
            <table class="table"><thead><tr><th>{{ __('Ereignis') }}</th><th>{{ __('In der App') }}</th><th>{{ __('E-Mail') }}</th></tr></thead><tbody>
                @foreach($events as $key => $label)
                    <tr><td>{{ $label }}</td>@foreach(['app', 'mail'] as $channel)<td><input type="checkbox" name="prefs[{{ $key }}][{{ $channel }}]" value="1" @checked($user->wants($key, $channel)) aria-label="{{ $label }} {{ $channel }}"></td>@endforeach</tr>
                @endforeach
            </tbody></table>
            <div class="p-5"><button class="btn btn-primary">{{ __('Speichern') }}</button></div>
        </form>
        <form method="post" action="{{ route('account.password') }}" class="card pad">
            @csrf
            <h2 class="h2 mb-4">{{ __('Passwort') }} <span class="muted text-sm">({{ __('freiwillig') }})</span></h2>
            @if($user->password)<x-field name="current_password" type="password" :label="__('Aktuelles Passwort')" autocomplete="current-password" hint="" />@endif
            <x-field name="password" type="password" :label="__('Neues Passwort')" minlength="10" required autocomplete="new-password" />
            <x-field name="password_confirmation" type="password" :label="__('Wiederholen')" required autocomplete="new-password" />
            <button class="btn">{{ __('Passwort speichern') }}</button>
        </form>
        <div class="card pad">
            <h2 class="h2 mb-2">{{ __('Meine Daten') }}</h2>
            <p class="mb-3 text-sm muted">{{ __('Lade alle zu dir gespeicherten Daten herunter oder lösche dein Konto. Beiträge bleiben ohne Namen erhalten.') }}</p>
            <a class="btn" href="{{ route('account.export') }}"><i class="bx bx-download"></i>{{ __('Daten exportieren') }}</a>
            <form method="post" action="{{ route('account.destroy') }}" class="mt-5" data-confirm="{{ __('Konto endgültig löschen?') }}">
                @csrf @method('delete')
                <x-field name="confirm" :label="__('Zur Bestätigung deine E-Mail-Adresse eingeben')" autocomplete="off" />
                <button class="btn btn-danger">{{ __('Konto löschen') }}</button>
            </form>
        </div>
    </div>
</x-layout>
