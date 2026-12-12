@props(['title' => null])
<section {{ $attributes->class('rounded-card border border-line bg-surface p-5 shadow-card') }}>
    @if ($title)
        <h2 class="mb-4 text-lg font-bold text-ink">{{ $title }}</h2>
    @endif
    {{ $slot }}
</section>
