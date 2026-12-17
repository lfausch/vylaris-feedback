<x-admin :title="__('Dateien')">
    <p class="mb-3 muted">{{ __('Belegter Speicher') }}: {{ \Illuminate\Support\Number::fileSize($total, 1) }}</p>
    <div class="card overflow-x-auto"><table class="table"><tbody>
        @forelse($files as $f)
            <tr><td>{{ $f->name }}<div class="hint">{{ $f->project->name }} · {{ $f->mime }} · {{ $f->created_at->format('d.m.Y') }}</div></td><td>{{ \Illuminate\Support\Number::fileSize($f->size, 1) }}</td>
                <td class="text-right"><form method="post" action="{{ route('admin.system.files.destroy', $f) }}" data-confirm="{{ __('Datei löschen?') }}">@csrf @method('delete')<button class="btn btn-sm btn-danger">{{ __('Löschen') }}</button></form></td></tr>
        @empty
            <tr><td class="muted">{{ __('Keine Dateien.') }}</td></tr>
        @endforelse
    </tbody></table></div>
    {{ $files->links() }}
</x-admin>
