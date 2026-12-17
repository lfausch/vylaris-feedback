<div class="mb-4 flex flex-wrap items-center gap-1">
    <a class="navlink" href="{{ route('admin.surveys', $project) }}"><i class="bx bx-arrow-back"></i>{{ __('Umfragen') }}</a>
    @php $manage = \App\Support\Access::can(auth()->user(), $project, 'surveys.manage'); @endphp
    @foreach(array_filter([$manage ? ['admin.surveys.edit', 'bx-edit', __('Formular')] : null, $manage ? ['admin.surveys.invitations', 'bx-mail-send', __('Einladungen')] : null, ['admin.surveys.results', 'bx-bar-chart-alt-2', __('Auswertung')]]) as [$route, $icon, $label])
        <a class="navlink" href="{{ route($route, [$project, $survey->id]) }}" @if(request()->routeIs($route)) aria-current="page" @endif><i class="bx {{ $icon }}"></i>{{ $label }}</a>
    @endforeach
    <span class="badge ml-auto">{{ ['draft' => __('Entwurf'), 'active' => __('Aktiv'), 'closed' => __('Abgeschlossen')][$survey->status] }}</span>
</div>
