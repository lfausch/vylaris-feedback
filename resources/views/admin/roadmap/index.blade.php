<x-admin :title="__('Roadmap')" :project="$project">
    <a class="btn btn-primary mb-4" href="{{ route('admin.roadmap.create', $project) }}"><i class="bx bx-plus"></i>{{ __('Neuer Eintrag') }}</a>
    <p class="hint mb-3">{{ __('Ziehe Karten, um Spalte oder Reihenfolge zu ändern. Ohne Maus: Eintrag öffnen und Spalte wählen.') }}</p>
    <div class="flex gap-4 overflow-x-auto pb-4" x-data="kanban">
        @foreach($columns as $column)
            <section class="w-64 shrink-0 rounded-2xl bg-raised p-3 xl:w-auto xl:min-w-0 xl:flex-1">
                <h2 class="h2 mb-3 flex items-center gap-2"><span class="dot" style="background: {{ $column->color }}"></span>{{ $column->name }}</h2>
                <div class="min-h-24 space-y-2" data-column="{{ $column->id }}" @dragover.prevent @drop.prevent="drop($event)">
                    @foreach($items->where('roadmap_column_id', $column->id) as $item)
                        <a data-card data-move="{{ route('admin.roadmap.move', [$project, $item->id]) }}" draggable="true" @dragstart="start($event)" @dragend="end()" href="{{ route('admin.roadmap.edit', [$project, $item->id]) }}" class="card block cursor-grab p-3 text-sm">
                            <span class="font-semibold">{{ $item->title }}</span>
                            <span class="hint block">{{ $item->feedback_count }} {{ __('Feedback') }}@if($item->assignee) · {{ $item->assignee->name }}@endif @if($item->visibility !== 'public') · {{ __('Intern') }}@endif</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</x-admin>
