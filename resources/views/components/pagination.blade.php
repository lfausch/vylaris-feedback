@if($paginator->hasPages())
<nav class="mt-6 flex items-center justify-between gap-3" aria-label="{{ __('Seiten') }}">
    @if($paginator->onFirstPage())<span class="btn opacity-50"><i class="bx bx-chevron-left"></i>{{ __('Zurück') }}</span>@else<a class="btn" rel="prev" href="{{ $paginator->previousPageUrl() }}"><i class="bx bx-chevron-left"></i>{{ __('Zurück') }}</a>@endif
    <span class="text-sm muted">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
    @if($paginator->hasMorePages())<a class="btn" rel="next" href="{{ $paginator->nextPageUrl() }}">{{ __('Weiter') }}<i class="bx bx-chevron-right"></i></a>@else<span class="btn opacity-50">{{ __('Weiter') }}<i class="bx bx-chevron-right"></i></span>@endif
</nav>
@endif
