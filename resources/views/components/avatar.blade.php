@props([
    'user',
    'size' => 'size-10',
    'shape' => 'circle',
])

{{-- Profile picture, or the first letter of the name on a solid coloured shape (circle, or a rounded rectangle for lists) when none is set. --}}
@php($rounding = $shape === 'rect' ? 'rounded-lg' : 'rounded-full')
@if ($user->avatar_url)
    <img src="{{ $user->avatar_url }}" alt="" loading="lazy" {{ $attributes->class([$size, $rounding, 'shrink-0 object-cover ring-1 ring-line']) }}>
@else
    <span aria-hidden="true" {{ $attributes->class([$size, $rounding, 'grid shrink-0 place-items-center bg-brand font-bold text-brand-ink']) }}>{{ mb_strtoupper(mb_substr(trim($user->name), 0, 1)) }}</span>
@endif
