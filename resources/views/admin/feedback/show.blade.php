<x-admin :title="'#'.$feedback->number.' '.$feedback->title" :project="$project">
    <div class="grid gap-5 xl:grid-cols-[1fr_20rem]">
        <div class="min-w-0 space-y-5">
            <form method="post" action="{{ route('admin.feedback.update', [$project, $feedback->number]) }}" class="card pad" data-guard>
                @csrf @method('put')
                <x-field name="title" :label="__('Titel')" :value="$feedback->title" required />
                <x-markdown-editor :label="__('Beschreibung')" :value="$feedback->body" rows="8" required />
                <div class="grid gap-x-3 sm:grid-cols-3">
                    <x-field name="status_id" :label="__('Status')" :value="$feedback->status_id" :options="$statuses->filter(fn ($s) => $s->active || $s->id === $feedback->status_id)->pluck('name', 'id')->all()" />
                    <x-field name="type" :label="__('Art')" :value="$feedback->type" :options="\App\Models\Feedback::typeLabels()" />
                    <x-field name="board_id" :label="__('Board')" :value="$feedback->board_id" :options="$boards->pluck('name', 'id')->all()" />
                    <x-field name="category_id" :label="__('Kategorie')" :value="$feedback->category_id" :options="['' => __('Keine')] + $categories->pluck('name', 'id')->all()" />
                    <x-field name="priority" :label="__('Priorität')" :value="$feedback->priority" :options="['' => __('Keine')] + \App\Models\Feedback::priorityLabels()" />
                    <x-field name="assignee_id" :label="__('Zuständig')" :value="$feedback->assignee_id" :options="['' => __('Niemand')] + $team->pluck('name', 'id')->all()" />
                </div>
                <x-field name="tags" :label="__('Tags (durch Komma getrennt)')" :value="$feedback->tags->pluck('name')->implode(', ')" />
                <x-field name="github_url" type="url" :label="__('GitHub-Issue oder Pull Request')" :value="$feedback->github_url" />
                <x-field name="reason" :label="__('Begründung der Statusänderung (öffentlich sichtbar)')" maxlength="500" />
                <button class="btn btn-primary">{{ __('Speichern') }}</button>
            </form>
            @if($feedback->attachments->isNotEmpty())
                <div class="card pad flex flex-wrap gap-2">@foreach($feedback->attachments as $file)<a class="btn btn-sm" href="{{ route('portal.attachment', [$project, $file->id]) }}"><i class="bx bx-paperclip"></i>{{ $file->name }}</a>@endforeach</div>
            @endif
            <div class="card pad">
                <h2 class="h2 mb-3">{{ __('Kommentare und interne Notizen') }}</h2>
                @forelse($comments as $c)
                    <div class="mb-3 rounded-xl border p-3 {{ $c->is_internal ? 'border-amber-500/50 bg-amber-500/5' : 'border-line' }}">
                        <div class="flex flex-wrap items-center gap-2 text-sm"><strong>{{ $c->user?->name }}</strong><span class="hint">{{ $c->created_at->format('d.m.Y H:i') }}</span>
                            @if($c->is_internal)<x-badge color="#f59e0b">{{ __('Intern') }}</x-badge>@endif @if($c->hidden_at)<x-badge color="#ef4444">{{ __('Ausgeblendet') }}</x-badge>@endif @if($c->trashed())<x-badge color="#ef4444">{{ __('Gelöscht') }}</x-badge>@endif
                            @if(\App\Support\Access::can(auth()->user(), $project, 'comments.moderate'))<form class="ml-auto" method="post" action="{{ route('admin.comment.visibility', [$project, $c->id]) }}">@csrf<button class="btn btn-sm">{{ $c->hidden_at ? __('Einblenden') : __('Ausblenden') }}</button></form>@endif
                        </div>
                        <div class="prose mt-1 !text-sm">{{ \App\Support\Markdown::render($c->body) }}</div>
                        @if($c->revisions->isNotEmpty() && \App\Support\Access::can(auth()->user(), $project, 'comments.moderate'))
                            <details class="mt-1 text-xs"><summary class="cursor-pointer muted">{{ __('Kommentarhistorie') }} ({{ $c->revisions->count() }})</summary>@foreach($c->revisions as $r)<div class="mt-1 border-l border-line pl-2"><span class="hint">{{ $r->created_at->format('d.m.Y H:i') }} · {{ $r->user?->name }}</span><div>{{ $r->body }}</div></div>@endforeach</details>
                        @endif
                    </div>
                @empty
                    <p class="muted text-sm">{{ __('Noch keine Kommentare.') }}</p>
                @endforelse
                @if(\App\Support\Access::can(auth()->user(), $project, 'comments.create'))
                    <form method="post" action="{{ route('portal.comment.store', [$project, $feedback->number]) }}" class="mt-3">
                        @csrf
                        <x-markdown-editor :label="__('Antwort oder Notiz')" rows="3" required />
                        <label class="check mb-2"><input type="checkbox" name="internal" value="1" checked>{{ __('Interne Notiz (nur Team)') }}</label>
                        <button class="btn">{{ __('Senden') }}</button>
                    </form>
                @endif
            </div>
        </div>
        <aside class="space-y-4">
            <div class="card pad space-y-3 text-sm">
                <div class="flex justify-between"><span class="muted">{{ __('Stimmen') }}</span><strong>{{ $feedback->votes_count }}</strong></div>
                <div class="flex justify-between"><span class="muted">{{ __('Erstellt von') }}</span><span>{{ $feedback->user?->name ?? __('Gast') }}</span></div>
                <a class="btn w-full" href="{{ route('portal.feedback.show', [$project, $feedback->number]) }}">{{ __('Öffentliche Ansicht') }}</a>
                @if($feedback->mergedInto)<p>{{ __('Duplikat von') }} <a class="link" href="{{ route('admin.feedback.show', [$project, $feedback->mergedInto->number]) }}">#{{ $feedback->mergedInto->number }}</a></p>@endif
                @unless($feedback->approved)<form method="post" action="{{ route('admin.feedback.action', [$project, $feedback->number, 'approve']) }}">@csrf<button class="btn btn-primary w-full">{{ __('Freigeben') }}</button></form>@endunless
                <form method="post" action="{{ route('admin.feedback.action', [$project, $feedback->number, 'archive']) }}">@csrf<button class="btn w-full"><i class="bx bx-archive"></i>{{ $feedback->archived_at ? __('Aus dem Archiv holen') : __('Archivieren') }}</button></form>
                @if($github && ! $feedback->github_url)<form method="post" action="{{ route('admin.feedback.action', [$project, $feedback->number, 'github']) }}">@csrf<button class="btn w-full"><i class="bx bxl-github"></i>{{ __('GitHub-Issue erstellen') }}</button></form>@endif
                <form method="post" action="{{ route('admin.feedback.destroy', [$project, $feedback->number]) }}" data-confirm="{{ __('Beitrag wirklich löschen?') }}">@csrf @method('delete')<button class="btn btn-danger w-full"><i class="bx bx-trash"></i>{{ __('Löschen') }}</button></form>
            </div>
            @unless($feedback->merged_into_id)
                <form method="post" action="{{ route('admin.feedback.action', [$project, $feedback->number, 'merge']) }}" class="card pad" data-confirm="{{ __('Beiträge zusammenführen? Das lässt sich nicht rückgängig machen.') }}">
                    @csrf
                    <x-field name="target" :label="__('Als Duplikat markieren von')" :options="$targets->mapWithKeys(fn ($t) => [$t->number => '#'.$t->number.' '.\Illuminate\Support\Str::limit($t->title, 40)])->all()" />
                    <button class="btn w-full">{{ __('Zusammenführen') }}</button>
                </form>
            @endunless
            @if($voters !== null)
                <details class="card pad text-sm"><summary class="h2 cursor-pointer">{{ __('Stimmen verwalten') }}</summary>
                    @foreach($voters as $v)
                        <form method="post" action="{{ route('admin.feedback.action', [$project, $feedback->number, 'vote-remove']) }}" class="mt-3 border-t border-line pt-2">
                            @csrf<input type="hidden" name="vote" value="{{ $v->id }}">
                            <div>{{ $v->user?->name ?? __('Anonym') }} <span class="hint">{{ $v->created_at->format('d.m.Y H:i') }}</span></div>
                            <div class="mt-1 flex gap-2"><input class="input" name="reason" required minlength="3" placeholder="{{ __('Begründung') }}" aria-label="{{ __('Begründung') }}"><button class="btn btn-sm btn-danger">{{ __('Entfernen') }}</button></div>
                        </form>
                    @endforeach
                </details>
            @endif
            <div class="card pad text-sm"><h2 class="h2 mb-2">{{ __('Änderungsverlauf') }}</h2><ol class="space-y-3">@foreach($history->take(30) as $h)<li><x-history :entry="$h" /></li>@endforeach</ol></div>
        </aside>
    </div>
</x-admin>
