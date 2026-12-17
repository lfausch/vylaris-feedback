@props(['entry'])
@php
    $labels = ['created' => __('Erstellt'), 'status' => __('Status'), 'title' => __('Titel'), 'body' => __('Beschreibung'), 'type' => __('Art'), 'board_id' => __('Board'),
        'category_id' => __('Kategorie'), 'priority' => __('Priorität'), 'assignee_id' => __('Zuständig'), 'github_url' => 'GitHub', 'github' => 'GitHub',
        'approved' => __('Freigegeben'), 'archived' => __('Archiv'), 'merged' => __('Zusammengeführt'), 'merged_from' => __('Zusammengeführt'), 'vote_removed' => __('Stimme entfernt')];
@endphp
<div class="font-medium">{{ $labels[$entry->field] ?? $entry->field }}
    @if(in_array($entry->field, ['status', 'merged', 'merged_from'])): {{ $entry->old_value ? $entry->old_value.' → ' : '' }}{{ $entry->new_value }}@endif
</div>
@if($entry->reason)<div class="muted">{{ $entry->reason }}</div>@endif
<div class="hint">{{ $entry->created_at->format('d.m.Y H:i') }}@if($entry->user) · {{ $entry->user->name }}@endif</div>
