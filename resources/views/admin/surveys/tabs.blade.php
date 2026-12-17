@php $manage = \App\Support\Access::can(auth()->user(), $project, 'surveys.manage'); @endphp
<div class="mb-5">
    <div class="mb-3 flex flex-wrap items-center gap-2">
        <a class="btn btn-sm" href="{{ route('admin.dashboard') }}"><i class="bx bx-arrow-back"></i>{{ __('Alle Umfragen') }}</a>
        <x-status :status="$survey->status" />
        @if($manage)
            <div class="ml-auto flex flex-wrap gap-2">
                <a class="btn btn-sm" href="{{ route('admin.surveys.preview', [$project, $survey->id]) }}" target="_blank" rel="noopener"><i class="bx bx-show"></i>{{ __('Vorschau') }}</a>
                <form method="post" action="{{ route('admin.surveys.status', [$project, $survey->id]) }}">
                    @csrf
                    <input type="hidden" name="status" value="{{ $survey->status === 'active' ? 'closed' : 'active' }}">
                    @if($survey->status === 'active')<button class="btn btn-sm"><i class="bx bx-stop-circle"></i>{{ __('Umfrage beenden') }}</button>
                    @else<button class="btn btn-sm btn-primary"><i class="bx bx-play-circle"></i>{{ $survey->status === 'closed' ? __('Wieder öffnen') : __('Aktivieren') }}</button>@endif
                </form>
            </div>
        @endif
    </div>
    @if($manage)
        <nav class="flex gap-1 overflow-x-auto border-b border-line pb-2">
            @foreach([['admin.surveys.edit', 'bx-edit', __('1. Formular')], ['admin.surveys.invitations', 'bx-mail-send', __('2. Versenden')], ['admin.surveys.results', 'bx-bar-chart-alt-2', __('3. Auswertung')]] as [$route, $icon, $label])
                <a class="navlink whitespace-nowrap" href="{{ route($route, [$project, $survey->id]) }}" @if(request()->routeIs($route)) aria-current="page" @endif><i class="bx {{ $icon }}"></i>{{ $label }}</a>
            @endforeach
        </nav>
    @endif
</div>
