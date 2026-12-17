<article id="item-{{ $item->id }}" class="card mb-3 p-4 target:border-accent">
    <h3 class="font-semibold">{{ $item->title }}</h3>
    @if($item->description)<div class="prose mt-1 !text-sm muted">{{ \App\Support\Markdown::render($item->description) }}</div>@endif
    <div class="mt-2 flex flex-wrap gap-2 text-xs muted">
        @if($showColumn ?? false)<x-badge :color="$item->column->color">{{ $item->column->name }}</x-badge>@endif
        @if($item->start_date || $item->end_date)<span><i class="bx bx-calendar"></i> {{ $item->start_date?->format('d.m.Y') }}{{ $item->end_date ? ' – '.$item->end_date->format('d.m.Y') : '' }}</span>@endif
        @if($item->visibility !== 'public')<x-badge color="#f59e0b">{{ __('Intern') }}</x-badge>@endif
        @if($item->assignee)<span><i class="bx bx-user"></i> {{ $item->assignee->name }}</span>@endif
    </div>
    @foreach($item->feedback as $f)
        <a class="mt-2 flex gap-2 rounded-lg bg-raised px-3 py-1.5 text-sm hover:text-accent" href="{{ route('portal.feedback.show', [$project, $f->number]) }}"><span class="font-bold"><i class="bx bx-up-arrow-alt"></i>{{ $f->votes_count }}</span>{{ $f->title }}</a>
    @endforeach
</article>
