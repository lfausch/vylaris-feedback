<x-layout :project="$project" :title="__('Roadmap')">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="h1">{{ __('Roadmap') }}</h1>
        <div class="flex gap-1">
            @foreach(['kanban' => ['bx-columns', __('Kanban')], 'list' => ['bx-list-ul', __('Liste')], 'timeline' => ['bx-time', __('Zeitachse')]] as $key => [$icon, $label])
                <a class="navlink" href="{{ request()->fullUrlWithQuery(['view' => $key]) }}" @if($mode === $key) aria-current="page" @endif><i class="bx {{ $icon }}"></i>{{ $label }}</a>
            @endforeach
        </div>
    </div>
    @if($items->isEmpty())
        <x-empty icon="bx-map-alt"><p>{{ __('Die Roadmap ist noch leer.') }}</p></x-empty>
    @elseif($mode === 'kanban')
        <div class="flex gap-4 overflow-x-auto pb-4">
            @foreach($columns as $column)
                <section class="w-72 shrink-0 lg:min-w-60 lg:flex-1">
                    <h2 class="h2 mb-3 flex items-center gap-2"><span class="dot" style="background: {{ $column->color }}"></span>{{ $column->name }} <span class="muted text-sm">{{ $items->where('roadmap_column_id', $column->id)->count() }}</span></h2>
                    @foreach($items->where('roadmap_column_id', $column->id) as $item)@include('portal.roadmap-card')@endforeach
                </section>
            @endforeach
        </div>
    @elseif($mode === 'list')
        @foreach($columns as $column)
            @continue($items->where('roadmap_column_id', $column->id)->isEmpty())
            <h2 class="h2 mt-6 mb-3 flex items-center gap-2"><span class="dot" style="background: {{ $column->color }}"></span>{{ $column->name }}</h2>
            @foreach($items->where('roadmap_column_id', $column->id) as $item)@include('portal.roadmap-card')@endforeach
        @endforeach
    @else
        @php $dated = $items->filter(fn ($i) => $i->start_date || $i->end_date)->sortBy(fn ($i) => $i->start_date ?? $i->end_date)->groupBy(fn ($i) => ($i->start_date ?? $i->end_date)->translatedFormat('F Y')); @endphp
        <ol class="ml-2 border-l-2 border-line pl-6">
            @foreach($dated as $month => $group)
                <li class="relative mb-6"><span class="absolute top-1.5 -left-[31px] size-3 rounded-full bg-accent"></span><h2 class="h2 mb-3">{{ $month }}</h2>@foreach($group as $item)@include('portal.roadmap-card', ['showColumn' => true])@endforeach</li>
            @endforeach
            @if(($undated = $items->filter(fn ($i) => ! $i->start_date && ! $i->end_date))->isNotEmpty())
                <li class="relative"><span class="absolute top-1.5 -left-[31px] size-3 rounded-full bg-line"></span><h2 class="h2 mb-3">{{ __('Ohne Termin') }}</h2>@foreach($undated as $item)@include('portal.roadmap-card', ['showColumn' => true])@endforeach</li>
            @endif
        </ol>
    @endif
</x-layout>
