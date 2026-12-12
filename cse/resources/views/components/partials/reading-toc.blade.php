{{-- "On this page": built by cseReading from the article's headings; the one being read is marked. --}}
<nav x-show="toc.length > 1" x-cloak aria-label="{{ __('cse::ui.reading.contents') }}">
    <p class="mb-2 px-2 text-xs font-semibold uppercase tracking-wide text-ink-subtle">{{ __('cse::ui.reading.contents') }}</p>
    <ul class="space-y-0.5 border-s border-line text-sm">
        <template x-for="entry in toc" :key="entry.id">
            <li>
                <a x-bind:href="'#' + entry.id" x-text="entry.title"
                   class="-ms-px block border-s-2 py-1.5 pe-2 leading-snug"
                   x-bind:class="[entry.level === 3 ? 'ps-6 text-[13px]' : 'ps-3', current === entry.id ? 'border-accent font-semibold text-ink' : 'border-transparent text-ink-muted hover:text-ink']"></a>
            </li>
        </template>
    </ul>
    <a href="#main" class="mt-3 inline-flex min-h-9 items-center px-2 text-xs font-semibold text-ink-subtle hover:text-ink">↑ {{ __('cse::ui.reading.top') }}</a>
</nav>
