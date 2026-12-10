@props([
    /** @var list<array{label: string, value: string, hint?: ?string}> */
    'items',
])

{{-- A row of small number cards (counts, sizes) at the top of an admin list. --}}
<div {{ $attributes->class('grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6') }}>
    @foreach ($items as $item)
        <div class="rounded-2xl bg-surface p-4 ring-1 ring-line">
            <p class="text-xs font-medium text-ink-muted">{{ $item['label'] }}</p>
            <p class="mt-1 text-2xl font-bold text-ink">{{ $item['value'] }}</p>
            @if (! empty($item['hint']))
                <p class="mt-0.5 text-xs text-ink-subtle">{{ $item['hint'] }}</p>
            @endif
        </div>
    @endforeach
</div>
