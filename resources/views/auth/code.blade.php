<x-layout :title="__('Code eingeben')">
    <div class="mx-auto max-w-sm">
        <h1 class="h1 mb-5 text-center">{{ __('Postfach prüfen') }}</h1>
        <form method="post" action="{{ route('login.code.check') }}" class="card pad">
            @csrf
            <p class="mb-4 text-sm muted">{{ __('Klicke auf den Link in der E-Mail oder gib den sechsstelligen Code ein.') }}</p>
            <x-field name="email" type="email" :label="__('E-Mail-Adresse')" :value="$email" required />
            <x-field name="code" :label="__('Code')" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" />
            <button class="btn btn-primary w-full">{{ __('Anmelden') }}</button>
        </form>
    </div>
</x-layout>
