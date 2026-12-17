<x-layout :project="$project" :title="$feedback->title">
    <a class="navlink mb-3 !inline-flex" href="{{ route('portal.board', $project) }}"><i class="bx bx-arrow-back"></i>{{ __('Zur Übersicht') }}</a>
    <div class="grid gap-6 lg:grid-cols-[1fr_17rem]">
        <div class="min-w-0">
            <article class="card pad">
                <div class="flex gap-4">
                    <x-vote :project="$project" :feedback="$feedback" :voted="$voted" />
                    <div class="min-w-0 flex-1">
                        <h1 class="h1">{{ $feedback->title }}</h1>
                        <div class="mt-2 flex items-center gap-2 text-sm muted"><x-avatar :user="$feedback->user" size="size-6" />{{ $feedback->user?->name ?? __('Gast') }} · {{ $feedback->created_at->diffForHumans() }}</div>
                        @unless($feedback->approved)<p class="mt-3"><x-badge color="#f59e0b">{{ __('Wartet auf Freigabe') }}</x-badge></p>@endunless
                        <div class="prose mt-4">{{ \App\Support\Markdown::render($feedback->body) }}</div>
                        @if($feedback->attachments->isNotEmpty())
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach($feedback->attachments as $file)
                                    <a class="btn btn-sm" href="{{ route('portal.attachment', [$project, $file->id]) }}"><i class="bx {{ $file->isImage() ? 'bx-image' : 'bx-paperclip' }}"></i>{{ $file->name }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </article>

            <section class="mt-6" aria-label="{{ __('Kommentare') }}">
                <h2 class="h2 mb-3">{{ __('Kommentare') }} ({{ $feedback->comments_count }})</h2>
                @forelse($threads as $comment)
                    @include('portal.comment', ['comment' => $comment, 'reply' => false])
                    <div class="ml-6 border-l border-line pl-4 sm:ml-10">
                        @foreach($replies->get($comment->id, []) as $child)
                            @include('portal.comment', ['comment' => $child, 'reply' => true])
                        @endforeach
                    </div>
                @empty
                    <x-empty icon="bx-conversation"><p>{{ __('Noch keine Kommentare.') }}</p></x-empty>
                @endforelse

                @if($project->setting('comments_enabled') && \App\Support\Access::can(auth()->user(), $project, 'comments.create'))
                    <form method="post" action="{{ route('portal.comment.store', [$project, $feedback->number]) }}" class="card pad mt-4" data-draft="comment:{{ $feedback->id }}">
                        @csrf
                        <x-markdown-editor :label="__('Dein Kommentar')" required minlength="2" maxlength="5000" />
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            @if($internal)<label class="check"><input type="checkbox" name="internal" value="1">{{ __('Interne Notiz (nur Team)') }}</label>@else<span></span>@endif
                            <button class="btn btn-primary">{{ __('Kommentieren') }}</button>
                        </div>
                    </form>
                @elseif(! auth()->check() && $project->setting('comments_enabled'))
                    <p class="mt-4 text-center"><a class="btn" href="{{ route('login') }}">{{ __('Zum Kommentieren anmelden') }}</a></p>
                @endif
            </section>
        </div>

        <aside class="space-y-4">
            <div class="card pad space-y-3 text-sm">
                <div><div class="hint">{{ __('Status') }}</div><x-badge :color="$feedback->status->color">{{ $feedback->status->name }}</x-badge></div>
                <div><div class="hint">{{ __('Art') }}</div>{{ \App\Models\Feedback::typeLabels()[$feedback->type] ?? $feedback->type }}</div>
                <div><div class="hint">{{ __('Board') }}</div>{{ $feedback->board->name }}</div>
                @if($feedback->category)<div><div class="hint">{{ __('Kategorie') }}</div><x-badge :color="$feedback->category->color">{{ $feedback->category->name }}</x-badge></div>@endif
                @if($feedback->tags->isNotEmpty())<div class="flex flex-wrap gap-1">@foreach($feedback->tags as $tag)<x-badge>{{ $tag->name }}</x-badge>@endforeach</div>@endif
                @auth
                    <form method="post" action="{{ route('portal.feedback.subscribe', [$project, $feedback->number]) }}">@csrf<button class="btn w-full"><i class="bx {{ $subscribed ? 'bxs-bell' : 'bx-bell' }}"></i>{{ $subscribed ? __('Nicht mehr folgen') : __('Folgen') }}</button></form>
                @endauth
                @if($internal)<a class="btn w-full" href="{{ route('admin.feedback.show', [$project, $feedback->number]) }}"><i class="bx bx-edit"></i>{{ __('Verwalten') }}</a>@endif
                @auth
                    <button type="button" class="link cursor-pointer text-xs !text-muted" data-open="report">{{ __('Beitrag melden') }}</button>
                @endauth
            </div>
            @if($roadmap->isNotEmpty())
                <div class="card pad text-sm"><h2 class="h2 mb-2">{{ __('Roadmap') }}</h2>@foreach($roadmap as $item)<a class="link block" href="{{ route('portal.roadmap', $project) }}#item-{{ $item->id }}">{{ $item->title }} <span class="muted">({{ $item->column->name }})</span></a>@endforeach</div>
            @endif
            @if($changelog->isNotEmpty())
                <div class="card pad text-sm"><h2 class="h2 mb-2">{{ __('Changelog') }}</h2>@foreach($changelog as $entry)<a class="link block" href="{{ route('portal.changelog.show', [$project, $entry->id]) }}">{{ $entry->title }}</a>@endforeach</div>
            @endif
            @if($history->isNotEmpty())
                <div class="card pad text-sm">
                    <h2 class="h2 mb-2">{{ __('Änderungsverlauf') }}</h2>
                    <ol class="space-y-3">@foreach($history->take(15) as $h)<li><x-history :entry="$h" /></li>@endforeach</ol>
                </div>
            @endif
        </aside>
    </div>
    @auth
        <dialog id="report" class="modal">
            <form method="post" action="{{ route('portal.feedback.report', [$project, $feedback->number]) }}">
                @csrf
                <x-field name="reason" type="textarea" :label="__('Warum meldest du diesen Beitrag?')" required maxlength="500" />
                <div class="flex justify-end gap-2"><button type="submit" class="btn" formmethod="dialog" formnovalidate>{{ __('Abbrechen') }}</button><button class="btn btn-primary">{{ __('Melden') }}</button></div>
            </form>
        </dialog>
    @endauth
</x-layout>
