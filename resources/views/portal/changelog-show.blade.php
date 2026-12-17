<x-layout :project="$project" :title="$entry->title">
    <div class="mx-auto max-w-3xl">
        <a class="navlink mb-3 !inline-flex" href="{{ route('portal.changelog', $project) }}"><i class="bx bx-arrow-back"></i>{{ __('Changelog') }}</a>
        <x-entry :project="$project" :entry="$entry" />
        @if($feedback->isNotEmpty() || $roadmap->isNotEmpty())
            <div class="card pad text-sm">
                <h2 class="h2 mb-2">{{ __('Verknüpft') }}</h2>
                @foreach($feedback as $f)<a class="link block" href="{{ route('portal.feedback.show', [$project, $f->number]) }}">#{{ $f->number }} {{ $f->title }}</a>@endforeach
                @foreach($roadmap as $item)<a class="link block" href="{{ route('portal.roadmap', $project) }}#item-{{ $item->id }}"><i class="bx bx-map-alt"></i> {{ $item->title }}</a>@endforeach
            </div>
        @endif
    </div>
</x-layout>
