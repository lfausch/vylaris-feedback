<x-admin :title="__('Moderation')" :project="$project">
    <h2 class="h2 mb-3">{{ __('Wartende Beiträge') }}</h2>
    @forelse($pending as $f)
        <div class="card pad mb-3">
            <a class="link" href="{{ route('admin.feedback.show', [$project, $f->number]) }}">{{ $f->title }}</a>
            <p class="hint">{{ $f->user?->name ?? __('Gast') }} · {{ $f->created_at->diffForHumans() }}</p>
            <p class="mt-1 text-sm">{{ \App\Support\Markdown::excerpt($f->body, 300) }}</p>
            <div class="mt-3 flex gap-2">
                <form method="post" action="{{ route('admin.feedback.action', [$project, $f->number, 'approve']) }}">@csrf<button class="btn btn-sm btn-primary">{{ __('Freigeben') }}</button></form>
                <form method="post" action="{{ route('admin.feedback.destroy', [$project, $f->number]) }}" data-confirm="{{ __('Beitrag wirklich löschen?') }}">@csrf @method('delete')<button class="btn btn-sm btn-danger">{{ __('Löschen') }}</button></form>
            </div>
        </div>
    @empty
        <x-empty icon="bx-check-shield"><p>{{ __('Nichts zu prüfen.') }}</p></x-empty>
    @endforelse
    <h2 class="h2 mt-8 mb-3">{{ __('Offene Meldungen') }}</h2>
    @forelse($reports as $r)
        <div class="card pad mb-3 text-sm">
            <p><a class="link" href="{{ route('admin.feedback.show', [$project, $r->feedback->number]) }}">#{{ $r->feedback->number }} {{ $r->feedback->title }}</a></p>
            @if($r->comment)<blockquote class="mt-1 border-l-2 border-line pl-3 muted">{{ $r->comment->body }}</blockquote>@endif
            <p class="mt-2">{{ $r->reason }} <span class="hint">– {{ $r->user?->name }}</span></p>
            <div class="mt-2 flex gap-2">
                @if($r->comment)<form method="post" action="{{ route('admin.comment.visibility', [$project, $r->comment_id]) }}">@csrf<button class="btn btn-sm">{{ $r->comment->hidden_at ? __('Einblenden') : __('Ausblenden') }}</button></form>@endif
                <form method="post" action="{{ route('admin.report.resolve', [$project, $r->id]) }}">@csrf<button class="btn btn-sm">{{ __('Erledigt') }}</button></form>
            </div>
        </div>
    @empty
        <p class="muted text-sm">{{ __('Keine offenen Meldungen.') }}</p>
    @endforelse
    <h2 class="h2 mt-8 mb-3">{{ __('Neueste Kommentare') }}</h2>
    <div class="card"><table class="table"><tbody>
        @forelse($comments as $c)
            <tr><td><a class="link" href="{{ route('admin.feedback.show', [$project, $c->feedback->number]) }}">#{{ $c->feedback->number }}</a></td><td>{{ \Illuminate\Support\Str::limit($c->body, 160) }}<div class="hint">{{ $c->user?->name }}</div></td>
                <td><form method="post" action="{{ route('admin.comment.visibility', [$project, $c->id]) }}">@csrf<button class="btn btn-sm">{{ $c->hidden_at ? __('Einblenden') : __('Ausblenden') }}</button></form></td></tr>
        @empty
            <tr><td class="muted">{{ __('Noch keine Kommentare.') }}</td></tr>
        @endforelse
    </tbody></table></div>
</x-admin>
