<x-layout :title="__('Anmelden')">
    <div class="mx-auto max-w-sm text-center">
        @if($valid)
            <form method="post" action="{{ route('login.consume', $token) }}" class="card pad">@csrf<h1 class="h1 mb-4">{{ __('Fast geschafft') }}</h1><button class="btn btn-primary w-full">{{ __('Jetzt anmelden') }}</button></form>
        @else
            <x-empty icon="bx-link-external"><p>{{ __('Der Link ist ungültig oder abgelaufen.') }}</p><a class="btn" href="{{ route('login') }}">{{ __('Neuen Link anfordern') }}</a></x-empty>
        @endif
    </div>
</x-layout>
