@props([
    /** @var list<array{label: string, value: string, hint?: ?string, href?: ?string, active?: bool}> */
    'items',
    'compact' => false,
])

{{-- A row of small number cards (counts, sizes) at the top of an admin list. --}}
<div {{ $attributes->class($compact ? 'grid grid-cols-4 gap-2 sm:grid-cols-7' : 'grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6') }}>
    @foreach ($items as $item)
        @php
            $tag = ! empty($item['href']) ? 'a' : 'div';
            $box = $compact
                ? 'flex aspect-square min-w-0 flex-col items-center justify-center rounded-2xl p-2 text-center ring-1'
                : 'rounded-2xl p-4 ring-1';
            $tone = ! empty($item['active']) ? 'bg-brand-soft ring-brand' : 'bg-surface ring-line';
            $link = $tag === 'a' ? ' transition hover:-translate-y-0.5 hover:ring-line-strong' : '';
        @endphp
        <{{ $tag }} @if ($tag === 'a') href="{{ $item['href'] }}" @endif class="{{ $box }} {{ $tone }}{{ $link }}">
            <p class="text-xs font-medium text-ink-muted {{ $compact ? 'leading-tight' : '' }}">{{ $item['label'] }}</p>
            <p class="{{ $compact ? 'text-xl' : 'mt-1 text-2xl' }} font-bold text-ink">{{ $item['value'] }}</p>
            @if (! empty($item['hint']))
                <p class="mt-0.5 text-[0.7rem] text-ink-subtle">{{ $item['hint'] }}</p>
            @endif
        </{{ $tag }}>
    @endforeach
</div>
