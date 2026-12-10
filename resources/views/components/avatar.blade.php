@props([
    'user',
    'size' => 'size-10',
])

{{-- Profile picture, or the first letter of the name on a solid coloured circle when none is set. --}}
@if ($user->avatar_url)
    <img src="{{ $user->avatar_url }}" alt="" loading="lazy" {{ $attributes->class([$size, 'shrink-0 rounded-full object-cover ring-1 ring-line']) }}>
@else
    <span aria-hidden="true" {{ $attributes->class([$size, 'grid shrink-0 place-items-center rounded-full bg-brand font-bold text-brand-ink']) }}>{{ mb_strtoupper(mb_substr(trim($user->name), 0, 1)) }}</span>
@endif
