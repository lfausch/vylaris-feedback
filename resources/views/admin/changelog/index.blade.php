<x-admin :title="__('Changelog')" :project="$project">
    <div class="mb-4 flex flex-wrap gap-2">
        <a class="btn btn-primary" href="{{ route('admin.changelog.create', $project) }}"><i class="bx bx-plus"></i>{{ __('Neuer Eintrag') }}</a>
        @if($github)<form method="post" action="{{ route('admin.changelog.import', $project) }}">@csrf<button class="btn"><i class="bx bxl-github"></i>{{ __('GitHub-Releases importieren') }}</button></form>@endif
    </div>
    <div class="card"><table class="table"><thead><tr><th>{{ __('Titel') }}</th><th>{{ __('Version') }}</th><th>{{ __('Status') }}</th><th>{{ __('Veröffentlichung') }}</th></tr></thead><tbody>
        @forelse($entries as $e)
            <tr><td><a class="link" href="{{ route('admin.changelog.edit', [$project, $e->id]) }}">{{ $e->title }}</a></td><td>{{ $e->version }}</td>
                <td><x-badge>{{ $e->isLive() ? __('Veröffentlicht') : ($e->status === 'scheduled' ? __('Geplant') : __('Entwurf')) }}</x-badge></td><td>{{ $e->published_at?->format('d.m.Y H:i') }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">{{ __('Noch keine Einträge.') }}</td></tr>
        @endforelse
    </tbody></table></div>
    {{ $entries->links() }}
</x-admin>
