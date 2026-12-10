@props([
    'name',
    'label',
    'help' => null,
    'required' => true,
    'errorBag' => 'default',
    'id' => null,
])

{{-- Password input with a show/hide button (typing a password on a phone is error-prone). --}}
@php
    $id ??= 'field-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $error = $errors->getBag($errorBag)->first($name);
@endphp

<div x-data="{ show: false }" class="grid gap-1.5">
    <label for="{{ $id }}" class="text-sm font-medium text-ink">{{ $label }}</label>
    <div class="relative">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="password"
            x-bind:type="show ? 'text' : 'password'"
            @if ($required) required @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            {{ $attributes->class(['h-12 w-full rounded-xl bg-surface pr-12 pl-4 text-ink ring-1 ring-line-strong outline-none ring-inset placeholder:text-ink-subtle focus:ring-2 focus:ring-focus', 'ring-accent-ink' => $error]) }}
        >
        <button
            type="button"
            x-on:click="show = ! show"
            class="absolute inset-y-0 right-0 grid w-12 cursor-pointer place-items-center rounded-r-xl text-ink-subtle hover:text-ink focus-visible:outline-2 focus-visible:outline-focus"
            x-bind:aria-label="show ? @js(__('account.hide_password')) : @js(__('account.show_password'))"
            aria-label="{{ __('account.show_password') }}"
        >
            <x-icon name="eye" class="size-5" x-show="! show" />
            <x-icon name="eye-off" class="size-5" x-show="show" x-cloak />
        </button>
    </div>
    @if ($help)
        <p class="text-xs text-ink-subtle">{{ $help }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="text-sm text-accent-ink">{{ $error }}</p>
    @endif
</div>
