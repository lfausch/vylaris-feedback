@extends('embed.layout')
@section('content')
    <h1 class="h2 mb-3">{{ __('Neuigkeiten') }} · {{ $project->name }}</h1>
    @forelse($entries as $entry)
        <article class="card mb-3 p-4">
            <div class="hint">{{ $entry->published_at->format('d.m.Y') }}@if($entry->version) · {{ $entry->version }}@endif</div>
            <h2 class="font-semibold"><a class="hover:text-accent" target="_blank" rel="noopener" href="{{ route('portal.changelog.show', [$project, $entry->id]) }}">{{ $entry->title }}</a></h2>
            <p class="mt-1 text-sm muted">{{ \App\Support\Markdown::excerpt($entry->body, 220) }}</p>
        </article>
    @empty
        <x-empty icon="bx-news"><p>{{ __('Noch keine Veröffentlichungen.') }}</p></x-empty>
    @endforelse
@endsection
