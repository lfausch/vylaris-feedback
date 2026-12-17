@props(['user' => null, 'size' => 'size-7'])
@if($user?->avatar_path)
    <img src="{{ route('media', $user->avatar_path) }}" alt="" class="{{ $size }} shrink-0 rounded-full object-cover">
@else
    <span class="{{ $size }} inline-flex shrink-0 items-center justify-center rounded-full bg-accent/15 text-[11px] font-bold text-accent" aria-hidden="true">{{ $user?->initials() ?? '?' }}</span>
@endif
