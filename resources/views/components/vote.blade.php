@props(['project', 'feedback', 'voted' => false])
@php $locked = ! $project->setting('voting_enabled') || $feedback->archived_at || ($project->setting('voting_closed_locked') && $feedback->status->is_closed); @endphp
<div x-data="vote(@js(route('portal.feedback.vote', [$project, $feedback->number])), @js((bool) $voted), @js((int) $feedback->votes_count))">
    <button type="button" class="vote" @click="toggle" :aria-pressed="voted" :disabled="busy || @js((bool) $locked)" aria-label="{{ __('Abstimmen') }}">
        <i class="bx bx-up-arrow-alt text-xl" aria-hidden="true"></i><span x-text="count">{{ $feedback->votes_count }}</span>
    </button>
</div>
