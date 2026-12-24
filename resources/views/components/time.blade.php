@props(['at', 'fallback' => null])
@if($at)<time datetime="{{ $at->toIso8601String() }}" title="{{ $at->timezone('Europe/Zurich')->format('d.m.Y H:i') }}">{{ $at->diffForHumans() }}</time>@else{{ $fallback }}@endif
