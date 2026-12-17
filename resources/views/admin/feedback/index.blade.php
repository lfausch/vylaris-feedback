<x-admin :title="__('Feedback')" :project="$project">
    <form method="get" class="card pad mb-4 grid gap-x-3 sm:grid-cols-4" data-autosubmit>
        <x-field name="q" type="search" :label="__('Suchen')" :value="request('q')" />
        <x-field name="state" :label="__('Ansicht')" :value="$state" :options="['open' => __('Aktiv'), 'archived' => __('Archiviert'), 'deleted' => __('Gelöscht'), 'all' => __('Alle')]" />
        <x-field name="status" :label="__('Status')" :value="request('status')" :options="['' => __('Alle')] + $statuses->pluck('name', 'id')->all()" />
        <x-field name="category" :label="__('Kategorie')" :value="request('category')" :options="['' => __('Alle')] + $categories->pluck('name', 'id')->all()" />
        <x-field name="board" :label="__('Board')" :value="request('board')" :options="['' => __('Alle')] + $boards->pluck('name', 'id')->all()" />
        <x-field name="priority" :label="__('Priorität')" :value="request('priority')" :options="['' => __('Alle')] + \App\Models\Feedback::priorityLabels()" />
        <x-field name="assignee" :label="__('Zuständig')" :value="request('assignee')" :options="['' => __('Alle')] + $team->pluck('name', 'id')->all()" />
        <x-field name="sort" :label="__('Sortierung')" :value="request('sort')" :options="['' => __('Neueste'), 'votes' => __('Beliebteste'), 'updated' => __('Zuletzt aktualisiert')]" />
        <button class="btn sm:col-span-4">{{ __('Filtern') }}</button>
    </form>
    @php
        $mayEdit = \App\Support\Access::can(auth()->user(), $project, 'feedback.edit') && $state !== 'deleted';
        $mayArchive = \App\Support\Access::can(auth()->user(), $project, 'feedback.moderate') && $state !== 'deleted';
    @endphp
    <div x-data="selection" @change="update">
    @if($mayEdit || $mayArchive)
        <form method="post" action="{{ route('admin.feedback.bulk', $project) }}" id="bulk" class="card mb-3 flex flex-wrap items-center gap-3 p-3 text-sm">
            @csrf
            <label class="check"><input type="checkbox" @change="all($event.target.checked)">{{ __('Alle auswählen') }}</label>
            <span class="muted" x-show="count" x-cloak><span x-text="count"></span> {{ __('ausgewählt') }}</span>
            <span class="flex-1"></span>
            @if($mayEdit)
                <select name="status_id" class="input !w-auto" aria-label="{{ __('Status') }}"><option value="">{{ __('Status ändern') }}</option>@foreach($statuses as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
                <select name="category_id" class="input !w-auto" aria-label="{{ __('Kategorie') }}"><option value="">{{ __('Kategorie ändern') }}</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
            @endif
            @if($mayArchive)<label class="check"><input type="checkbox" name="archive" value="1">{{ __('Archivieren') }}</label>@endif
            <button class="btn btn-primary" :disabled="!count">{{ __('Anwenden') }}</button>
        </form>
    @endif
    <div class="card overflow-x-auto">
        <table class="table"><thead><tr>@if($mayEdit || $mayArchive)<th></th>@endif<th>#</th><th>{{ __('Titel') }}</th><th>{{ __('Status') }}</th><th>{{ __('Priorität') }}</th><th>{{ __('Stimmen') }}</th><th></th></tr></thead><tbody>
            @forelse($items as $f)
                <tr>
                    @if($mayEdit || $mayArchive)<td><input type="checkbox" name="numbers[]" value="{{ $f->number }}" form="bulk" class="accent-[var(--accent)]" aria-label="{{ $f->title }}"></td>@endif
                    <td class="muted">{{ $f->number }}</td>
                    <td><a class="link" href="{{ route('admin.feedback.show', [$project, $f->number]) }}">{{ $f->title }}</a><div class="hint">{{ $f->board->name }} · {{ $f->category?->name }} · {{ $f->assignee?->name }}</div></td>
                    <td><x-badge :color="$f->status->color">{{ $f->status->name }}</x-badge>@unless($f->approved) <x-badge color="#f59e0b">{{ __('Wartet auf Freigabe') }}</x-badge>@endunless</td>
                    <td>{{ \App\Models\Feedback::priorityLabels()[$f->priority] ?? '–' }}</td>
                    <td>{{ $f->votes_count }}</td>
                    <td>@if($f->trashed())<form method="post" action="{{ route('admin.feedback.action', [$project, $f->number, 'restore']) }}">@csrf<button class="btn btn-sm">{{ __('Wiederherstellen') }}</button></form>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">{{ __('Keine Beiträge gefunden.') }}</td></tr>
            @endforelse
        </tbody></table>
    </div>
    </div>
    {{ $items->links() }}
</x-admin>
