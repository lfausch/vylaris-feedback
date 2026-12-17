<div id="comment-{{ $comment->id }}" class="card mb-3 p-4 {{ $comment->is_internal ? 'border-amber-500/50 bg-amber-500/5' : ($comment->is_official ? 'border-accent/50' : '') }}" x-data="{ edit: false, reply: false }">
    @if($comment->trashed())
        <p class="text-sm muted italic">{{ __('Kommentar gelöscht.') }}</p>
    @else
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <x-avatar :user="$comment->user" size="size-6" />
            <span class="font-semibold">{{ $comment->user?->name ?? __('Gelöschter Benutzer') }}</span>
            @if($comment->is_official)<x-badge class="!border-accent text-accent"><i class="bx bxs-badge-check"></i>{{ __('Projektteam') }}</x-badge>@endif
            @if($comment->is_internal)<x-badge color="#f59e0b">{{ __('Intern') }}</x-badge>@endif
            @if($comment->hidden_at)<x-badge color="#ef4444">{{ __('Ausgeblendet') }}</x-badge>@endif
            <span class="muted text-xs">{{ $comment->created_at->diffForHumans() }}@if($comment->edited_at) · {{ __('bearbeitet') }}@endif</span>
        </div>
        <div class="prose mt-2" x-show="!edit">{{ \App\Support\Markdown::render($comment->body) }}</div>
        @auth
            <div class="mt-2 flex flex-wrap gap-3 text-xs" x-show="!edit">
                @if($project->setting('comments_enabled'))<button type="button" class="link cursor-pointer" @click="reply = !reply">{{ __('Antworten') }}</button>@endif
                @if($comment->user_id === auth()->id())<button type="button" class="link cursor-pointer" @click="edit = true">{{ __('Bearbeiten') }}</button>@endif
                @if($comment->user_id === auth()->id() || $moderate)
                    <form method="post" action="{{ route('portal.comment.destroy', [$project, $comment->id]) }}" data-confirm="{{ __('Kommentar wirklich löschen?') }}">@csrf @method('delete')<button class="link cursor-pointer !text-red-500">{{ __('Löschen') }}</button></form>
                @endif
                @if($comment->user_id !== auth()->id())
                    <details><summary class="link cursor-pointer !text-muted">{{ __('Melden') }}</summary>
                        <form method="post" action="{{ route('portal.feedback.report', [$project, $feedback->number]) }}" class="mt-2 flex gap-2">@csrf<input type="hidden" name="comment_id" value="{{ $comment->id }}"><input class="input" name="reason" required maxlength="500" placeholder="{{ __('Begründung') }}" aria-label="{{ __('Begründung') }}"><button class="btn btn-sm">{{ __('Melden') }}</button></form>
                    </details>
                @endif
            </div>
            @if($comment->user_id === auth()->id())
                <form x-show="edit" x-cloak method="post" action="{{ route('portal.comment.update', [$project, $comment->id]) }}" class="mt-2">
                    @csrf @method('put')
                    <textarea class="input" name="body" rows="4" required minlength="2" maxlength="5000" aria-label="{{ __('Text') }}">{{ $comment->body }}</textarea>
                    <div class="mt-2 flex gap-2"><button class="btn btn-sm btn-primary">{{ __('Speichern') }}</button><button type="button" class="btn btn-sm" @click="edit = false">{{ __('Abbrechen') }}</button></div>
                </form>
            @endif
            <form x-show="reply" x-cloak method="post" action="{{ route('portal.comment.store', [$project, $feedback->number]) }}" class="mt-3">
                @csrf<input type="hidden" name="parent_id" value="{{ $comment->id }}">
                <textarea class="input" name="body" rows="3" required minlength="2" maxlength="5000" aria-label="{{ __('Antworten') }}">{{ $reply && $comment->user ? '@'.$comment->user->username.' ' : '' }}</textarea>
                <button class="btn btn-sm btn-primary mt-2">{{ __('Antwort senden') }}</button>
            </form>
        @endauth
    @endif
</div>
