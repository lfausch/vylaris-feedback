<x-layout>
    <div class="mb-8 text-center">
        <h1 class="text-3xl font-bold tracking-tight">{{ __('Wo möchtest du mitreden?') }}</h1>
        <p class="mt-2 muted">{{ __('Wähle ein Projekt, teile Ideen und stimme über Vorschläge ab.') }}</p>
    </div>
    @if($projects->isEmpty())
        <x-empty icon="bx-folder-open">
            <p>{{ __('Noch keine Projekte sichtbar.') }}</p>
            @guest<a class="btn btn-primary" href="{{ route('login') }}">{{ __('Anmelden') }}</a>@endguest
            @auth @can('superadmin')<a class="btn btn-primary" href="{{ route('admin.organizations') }}">{{ __('Projekt anlegen') }}</a>@endcan @endauth
        </x-empty>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($projects as $p)
                <a href="{{ route('portal.board', $p) }}" class="card pad block transition-colors hover:border-accent" style="--accent: {{ $p->accent }}">
                    <div class="flex items-center gap-3">
                        @if($p->logo_path)<img src="{{ route('media', $p->logo_path) }}" alt="" class="size-10 rounded-xl object-cover">@else<span class="flex size-10 items-center justify-center rounded-xl bg-accent/15 text-accent"><i class="bx bx-cube text-xl"></i></span>@endif
                        <div><h2 class="h2">{{ $p->name }}</h2><p class="hint">{{ $p->organization->name }}</p></div>
                        @unless($p->isPublic())<i class="bx bx-lock-alt ml-auto muted" title="{{ __('Privat') }}"></i>@endunless
                    </div>
                    <p class="mt-3 line-clamp-2 text-sm muted">{{ $p->description }}</p>
                    <p class="mt-3 text-xs muted">{{ trans_choice(':count Beitrag|:count Beiträge', $p->feedback_count) }}</p>
                </a>
            @endforeach
        </div>
    @endif
</x-layout>
