<a href="{{ route('cse.language', app()->getLocale() === 'bn' ? 'en' : 'bn') }}" class="inline-flex h-10 items-center rounded-xl border border-line px-3 text-sm font-semibold text-ink-muted hover:bg-surface-muted" aria-label="{{ __('cse::ui.language_label') }}">
    {{ __('cse::ui.language') }}
</a>
<button type="button" x-data="cseTheme" x-on:click="toggle()" class="grid size-10 cursor-pointer place-items-center rounded-xl border border-line text-ink-muted hover:bg-surface-muted">
    <span class="sr-only">{{ __('cse::ui.theme') }}</span>
    <svg class="size-5 dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/></svg>
    <svg class="hidden size-5 dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
</button>
