<x-layout :project="$project" title="Changelog">
    <div class="mx-auto max-w-3xl">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <h1 class="h1">{{ __('Changelog') }}</h1>
            <div class="flex gap-2">
                <a class="btn btn-sm" href="{{ route('portal.rss', $project) }}"><i class="bx bx-rss"></i>RSS</a>
                @auth<form method="post" action="{{ route('portal.follow', $project) }}">@csrf<button class="btn btn-sm"><i class="bx {{ $following ? 'bxs-bell' : 'bx-bell' }}"></i>{{ $following ? __('Nicht mehr folgen') : __('Folgen') }}</button></form>@endauth
            </div>
        </div>
        <div class="mb-6 flex flex-wrap gap-1">
            <a class="navlink" href="{{ route('portal.changelog', $project) }}" @unless(request('category')) aria-current="page" @endunless>{{ __('Alle') }}</a>
            @foreach(\App\Support\Labels::changelog() as $key => [$label, $color])
                <a class="navlink" href="{{ route('portal.changelog', [$project, 'category' => $key]) }}" @if(request('category') === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
        @forelse($entries as $entry)
            <x-entry :project="$project" :entry="$entry" />
        @empty
            <x-empty icon="bx-news"><p>{{ __('Noch keine Veröffentlichungen.') }}</p></x-empty>
        @endforelse
        {{ $entries->links() }}
    </div>
</x-layout>
