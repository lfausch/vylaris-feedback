<x-layout :title="__('Anmelden')">
    <div class="mx-auto max-w-sm">
        <h1 class="h1 mb-5 text-center">{{ __('Anmelden') }}</h1>
        <form method="post" action="{{ route('login.send') }}" class="card pad">
            @csrf
            <x-field name="email" type="email" :label="__('E-Mail-Adresse')" required autocomplete="email" />
            @if($registration)<x-field name="name" :label="__('Name (nur beim ersten Mal)')" autocomplete="name" />@endif
            <button class="btn btn-primary w-full"><i class="bx bx-envelope"></i>{{ __('Anmeldelink senden') }}</button>
        </form>
        @if($oidc)<a class="btn mt-3 w-full" href="{{ route('oidc.redirect') }}"><i class="bx bx-shield-quarter"></i>{{ __('Mit :provider anmelden', ['provider' => \App\Support\Settings::get('oidc.label') ?: 'VylarisAuth']) }}</a>@endif
        <details class="card pad mt-3">
            <summary class="cursor-pointer text-sm font-semibold">{{ __('Mit Passwort anmelden') }}</summary>
            <form method="post" action="{{ route('login.password') }}" class="mt-4">
                @csrf
                <x-field name="email" type="email" :label="__('E-Mail-Adresse')" required autocomplete="username" />
                <x-field name="password" type="password" :label="__('Passwort')" required autocomplete="current-password" />
                <label class="check mb-3"><input type="checkbox" name="remember" value="1">{{ __('Angemeldet bleiben') }}</label>
                <button class="btn w-full">{{ __('Anmelden') }}</button>
                <p class="hint">{{ __('Passwort vergessen? Melde dich per Link an und setze im Konto ein neues.') }}</p>
            </form>
        </details>
    </div>
</x-layout>
