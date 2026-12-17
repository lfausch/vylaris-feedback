@extends('embed.layout')
@section('content')
    <h1 class="h2 mb-3">{{ __('Roadmap') }} · {{ $project->name }}</h1>
    <div class="flex gap-3 overflow-x-auto">
        @foreach($columns as $column)
            <section class="w-52 shrink-0 md:flex-1">
                <h2 class="mb-2 flex items-center gap-2 text-sm font-semibold"><span class="dot" style="background: {{ $column->color }}"></span>{{ $column->name }}</h2>
                @forelse($column->items as $item)<div class="card mb-2 p-3 text-sm">{{ $item->title }}</div>@empty<p class="hint">–</p>@endforelse
            </section>
        @endforeach
    </div>
    <p class="mt-3 text-center"><a class="link text-sm" target="_blank" rel="noopener" href="{{ route('portal.roadmap', $project) }}">{{ __('Ganze Roadmap ansehen') }}</a></p>
@endsection
