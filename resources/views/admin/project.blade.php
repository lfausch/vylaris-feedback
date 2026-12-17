<x-admin :title="__('Übersicht')" :project="$project">
    @if($pending || $reports)<a class="card pad mb-4 flex items-center gap-3 border-amber-500/50" href="{{ route('admin.moderation', $project) }}"><i class="bx bx-shield text-xl text-amber-500"></i>{{ __(':pending Beiträge warten auf Freigabe, :reports offene Meldungen.', ['pending' => $pending, 'reports' => $reports]) }}</a>@endif
    <x-stats :stats="$stats" />
    <div class="card mt-4">
        <h2 class="h2 p-5 pb-2">{{ __('Neueste Beiträge') }}</h2>
        <table class="table"><tbody>
            @forelse($recent as $f)<tr><td><a class="link" href="{{ route('admin.feedback.show', [$project, $f->number]) }}">{{ $f->title }}</a></td><td><x-badge :color="$f->status->color">{{ $f->status->name }}</x-badge></td><td class="muted">{{ $f->created_at->diffForHumans() }}</td></tr>@empty<tr><td class="muted">{{ __('Noch keine Beiträge.') }}</td></tr>@endforelse
        </tbody></table>
    </div>
</x-admin>
