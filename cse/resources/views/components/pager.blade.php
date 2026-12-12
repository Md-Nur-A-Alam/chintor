@props(['paginator'])
@if ($paginator->hasPages())
    <nav class="mt-6 flex items-center justify-between gap-3" aria-label="{{ __('cse::ui.bank.page', ['page' => $paginator->currentPage(), 'pages' => $paginator->lastPage()]) }}">
        @if ($paginator->onFirstPage())
            <span class="inline-flex min-h-11 items-center rounded-xl border border-line px-4 text-sm font-semibold text-ink-subtle">{{ __('cse::ui.bank.prev') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-11 items-center rounded-xl border border-line px-4 text-sm font-semibold text-ink hover:bg-surface-muted">{{ __('cse::ui.bank.prev') }}</a>
        @endif
        <span class="text-sm text-ink-muted">{{ __('cse::ui.bank.page', ['page' => $paginator->currentPage(), 'pages' => $paginator->lastPage()]) }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-11 items-center rounded-xl bg-brand px-4 text-sm font-semibold text-brand-ink hover:opacity-90">{{ __('cse::ui.bank.next') }}</a>
        @else
            <span class="inline-flex min-h-11 items-center rounded-xl border border-line px-4 text-sm font-semibold text-ink-subtle">{{ __('cse::ui.bank.next') }}</span>
        @endif
    </nav>
@endif
