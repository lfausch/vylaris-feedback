<x-layout :project="$project" :title="__('Feedback')">
    @php $filtered = collect(request()->only('q', 'board', 'type', 'status', 'category'))->filter()->count(); @endphp
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div><h1 class="h1">{{ $project->name }}</h1><p class="mt-1 max-w-2xl muted">{{ $project->description }}</p></div>
        <a class="btn btn-primary" href="{{ route('portal.feedback.create', array_filter(['project' => $project, 'board' => request('board')])) }}"><i class="bx bx-plus"></i>{{ __('Feedback einreichen') }}</a>
    </div>
    <div class="grid gap-6 lg:grid-cols-[1fr_16rem]">
        <section>
            <div class="mb-4 flex flex-wrap gap-1">
                @foreach(['top' => __('Beliebteste'), 'new' => __('Neueste'), 'updated' => __('Zuletzt aktualisiert')] as $key => $label)
                    <a class="navlink" href="{{ request()->fullUrlWithQuery(['sort' => $key, 'page' => null]) }}" @if($sort === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </div>
            @forelse($items as $item)
                <article class="card mb-3 flex gap-4 p-4">
                    <x-vote :project="$project" :feedback="$item" :voted="$voted->has($item->id)" />
                    <a href="{{ route('portal.feedback.show', [$project, $item->number]) }}" class="min-w-0 flex-1">
                        <h2 class="h2 hover:text-accent">{{ $item->title }}</h2>
                        <p class="mt-1 line-clamp-2 text-sm muted">{{ \App\Support\Markdown::excerpt($item->body) }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-xs muted">
                            <x-badge :color="$item->status->color">{{ $item->status->name }}</x-badge>
                            @if($item->category)<x-badge :color="$item->category->color">{{ $item->category->name }}</x-badge>@endif
                            @unless($item->approved)<x-badge color="#f59e0b">{{ __('Wartet auf Freigabe') }}</x-badge>@endunless
                            <span><i class="bx bx-comment"></i> {{ $item->comments_count }}</span>
                            <span>{{ $item->created_at->diffForHumans() }}</span>
                        </div>
                    </a>
                </article>
            @empty
                <x-empty icon="bx-bulb"><p>{{ __('Keine Beiträge gefunden.') }}</p>
                    @if($filtered)<a class="link" href="{{ route('portal.board', $project) }}">{{ __('Filter zurücksetzen') }}</a>
                    @else<a class="link" href="{{ route('portal.feedback.create', $project) }}">{{ __('Mach den ersten Vorschlag.') }}</a>@endif
                </x-empty>
            @endforelse
            {{ $items->links() }}
        </section>
        <aside class="order-first lg:order-none" x-data="{ filters: false }">
            <button type="button" class="btn w-full lg:hidden" @click="filters = !filters" :aria-expanded="filters"><i class="bx bx-filter-alt"></i>{{ __('Suchen und filtern') }}@if($filtered) ({{ $filtered }})@endif</button>
            <form method="get" class="card pad mt-3 hidden lg:mt-0 lg:block" :class="filters && '!block'" data-autosubmit>
                <input type="hidden" name="sort" value="{{ $sort }}">
                <x-field name="q" type="search" :label="__('Suchen')" :value="request('q')" />
                <x-field name="board" :label="__('Board')" :value="request('board')" :options="['' => __('Alle')] + $boards->pluck('name', 'id')->all()" />
                <x-field name="type" :label="__('Art')" :value="request('type')" :options="['' => __('Alle')] + \App\Models\Feedback::typeLabels()" />
                <x-field name="status" :label="__('Status')" :value="request('status')" :options="['' => __('Alle')] + $statuses->pluck('name', 'id')->all()" />
                <x-field name="category" :label="__('Kategorie')" :value="request('category')" :options="['' => __('Alle')] + $categories->pluck('name', 'id')->all()" />
                <button class="btn w-full"><i class="bx bx-filter-alt"></i>{{ __('Filtern') }}</button>
                @if($filtered)<a class="link mt-3 block text-center text-sm" href="{{ route('portal.board', $project) }}">{{ __('Filter zurücksetzen') }}</a>@endif
            </form>
        </aside>
    </div>
</x-layout>
