@props([
    'name',
    'label',
    'accept' => null,
    'multiple' => false,
    'help' => null,
    'id' => null,
])

{{-- File picker that looks like one: a dashed drop box with a clear button and the chosen file names beside it. --}}
@php
    $key = str_replace(['[', ']'], ['.', ''], rtrim($name, '[]'));
    $id ??= 'file-'.str_replace('.', '-', $key);
@endphp

<div x-data="{ names: [] }" class="grid gap-1.5">
    <span class="text-sm font-medium text-ink">{{ $label }}</span>

    <label for="{{ $id }}" class="flex cursor-pointer flex-wrap items-center gap-3 rounded-xl border-2 border-dashed border-line-strong bg-surface-muted/60 p-3 transition hover:border-brand hover:bg-brand-soft/40 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-focus">
        <input
            id="{{ $id }}"
            type="file"
            name="{{ $name }}"
            @if ($accept) accept="{{ $accept }}" @endif
            @if ($multiple) multiple @endif
            class="sr-only"
            x-on:change="names = [...$event.target.files].map((file) => file.name)"
        >
        <span class="inline-flex items-center gap-2 rounded-full bg-brand px-4 py-2 text-sm font-semibold text-brand-ink"><x-icon name="upload" class="size-4" /> ফাইল বাছুন</span>
        <span class="min-w-0 flex-1 truncate text-sm text-ink-muted" x-text="names.length ? names.join(', ') : 'কোনো ফাইল বাছা হয়নি'">কোনো ফাইল বাছা হয়নি</span>
    </label>

    @if ($help)
        <p class="text-xs text-ink-subtle">{{ $help }}</p>
    @endif
    @error($key) <p class="text-sm text-accent-ink">{{ $message }}</p> @enderror
    @error($key.'.*') <p class="text-sm text-accent-ink">{{ $message }}</p> @enderror
</div>
