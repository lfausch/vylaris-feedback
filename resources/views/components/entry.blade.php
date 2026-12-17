@props(['project', 'entry'])
@php [$label, $color] = \App\Support\Labels::changelog()[$entry->category] ?? \App\Support\Labels::changelog()['other']; @endphp
<article class="card pad mb-5">
    <div class="flex flex-wrap items-center gap-2 text-xs muted">
        <x-badge :color="$color">{{ $label }}</x-badge>
        @if($entry->version)<x-badge>{{ $entry->version }}</x-badge>@endif
        <time datetime="{{ $entry->published_at?->toDateString() }}">{{ $entry->published_at?->translatedFormat('j. F Y') }}</time>
    </div>
    <h2 class="mt-3 text-xl font-bold tracking-tight"><a class="hover:text-accent" href="{{ route('portal.changelog.show', [$project, $entry->id]) }}">{{ $entry->title }}</a></h2>
    <div class="prose mt-3">{{ \App\Support\Markdown::render($entry->body) }}</div>
    @foreach($entry->attachments as $file)
        @if($file->isImage())<img loading="lazy" class="mt-4 rounded-xl border border-line" src="{{ route('portal.attachment', [$project, $file->id]) }}" alt="{{ $file->name }}">
        @else<a class="btn btn-sm mt-3" href="{{ route('portal.attachment', [$project, $file->id]) }}"><i class="bx bx-paperclip"></i>{{ $file->name }}</a>@endif
    @endforeach
</article>
