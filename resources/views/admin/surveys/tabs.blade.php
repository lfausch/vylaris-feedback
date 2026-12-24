<div class="mb-5">
    <div class="mb-3 flex flex-wrap items-center gap-2">
        <nav class="crumbs !mb-0" aria-label="{{ __('Brotkrumen') }}"><a href="{{ route('admin.dashboard') }}"><i class="bx bx-arrow-back" aria-hidden="true"></i> {{ __('Alle Umfragen') }}</a></nav>
        <x-status :status="$survey->status" />
        <div class="ml-auto flex flex-wrap gap-2">
            <a class="btn btn-sm" href="{{ route('admin.surveys.preview', $survey->id) }}" target="_blank" rel="noopener"><i class="bx bx-show"></i>{{ __('Vorschau') }}</a>
            <form method="post" action="{{ route('admin.surveys.status', $survey->id) }}">
                @csrf
                <input type="hidden" name="status" value="{{ $survey->status === 'active' ? 'closed' : 'active' }}">
                @if($survey->status === 'active')<button class="btn btn-sm"><i class="bx bx-stop-circle"></i>{{ __('Umfrage beenden') }}</button>
                @else<button class="btn btn-sm btn-primary"><i class="bx bx-play-circle"></i>{{ $survey->status === 'closed' ? __('Wieder öffnen') : __('Aktivieren') }}</button>@endif
            </form>
        </div>
    </div>
    <nav class="flex gap-1 overflow-x-auto border-b border-line pb-2">
        @foreach([['admin.surveys.edit', 'bx-edit', __('1. Formular')], ['admin.surveys.invitations', 'bx-mail-send', __('2. Versenden')], ['admin.surveys.results', 'bx-bar-chart-alt-2', __('3. Auswertung')]] as [$route, $icon, $label])
            <a class="navlink whitespace-nowrap" href="{{ route($route, $survey->id) }}" @if(request()->routeIs($route)) aria-current="page" @endif><i class="bx {{ $icon }}"></i>{{ $label }}</a>
        @endforeach
    </nav>
</div>
