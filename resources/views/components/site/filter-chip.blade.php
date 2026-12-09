@props([
    'name',
    'value',
    'checked' => false,
])

{{-- A checkbox shown as a pill; several can be on at once. Lives inside a GET filter form. --}}
<label {{ $attributes->class(['inline-flex cursor-pointer']) }}>
    <input type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked($checked) class="peer sr-only">
    <span class="inline-flex min-h-9 items-center gap-1.5 rounded-full bg-surface px-3 text-sm font-semibold text-ink-muted ring-1 ring-line transition select-none hover:text-ink hover:ring-line-strong peer-checked:bg-brand peer-checked:text-brand-ink peer-checked:ring-brand peer-focus-visible:ring-2 peer-focus-visible:ring-focus">
        {{ $slot }}
    </span>
</label>
