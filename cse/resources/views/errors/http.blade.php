@php($key = $status === 404 ? 'not_found' : 'generic')
<x-cse::layout :title="__('cse::ui.errors.'.$key.'.title')">
    <div class="mx-auto max-w-xl py-16 text-center">
        <p class="text-6xl font-bold text-brand dark:text-teal-300">{{ $status }}</p>
        <h1 class="mt-4 text-2xl font-bold text-ink">{{ __('cse::ui.errors.'.$key.'.title') }}</h1>
        <p class="mt-2 text-ink-muted">{{ __('cse::ui.errors.'.$key.'.body') }}</p>
        <a href="{{ route('cse.dashboard') }}" class="mt-6 inline-flex min-h-11 items-center rounded-xl bg-accent px-5 font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.errors.home') }}</a>
    </div>
</x-cse::layout>
