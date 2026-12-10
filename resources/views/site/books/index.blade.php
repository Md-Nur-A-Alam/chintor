@use('App\Support\Localization')

@php
    $classOptions = collect(range(1, 12))->mapWithKeys(fn (int $class) => [$class => __('site.class_n', ['class' => Localization::digits($class)])]);
    $field = 'h-11 w-full rounded-xl bg-surface px-3.5 text-ink ring-1 ring-line-strong outline-none ring-inset focus:ring-2 focus:ring-focus';
@endphp

<x-layouts.app :title="__('site.book.index_title')" :description="__('site.book.index_subtitle')">
    <x-site.page-hero :title="__('site.book.index_title')" :subtitle="__('site.book.index_subtitle')" />

    <div class="container-page py-8 lg:py-10">
        {{-- Filters: plain GET form, so it works without JavaScript and the link can be shared --}}
        <form method="GET" action="{{ Localization::route('books.index') }}" x-data="{ open: {{ $isFiltered ? 'true' : 'false' }} }" class="rounded-[1.25rem] bg-surface p-4 shadow-card ring-1 ring-line sm:p-5">
            <div class="flex items-center gap-3">
                <label class="relative min-w-0 flex-1">
                    <span class="sr-only">{{ __('site.book.filter.search') }}</span>
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-ink-subtle" />
                    <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('site.book.filter.search_placeholder') }}" class="{{ $field }} pl-10">
                </label>
                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="inline-flex h-11 shrink-0 cursor-pointer items-center gap-2 rounded-xl px-4 text-sm font-semibold text-ink ring-1 ring-line-strong ring-inset hover:bg-surface-muted lg:hidden">
                    <x-icon name="filter" class="size-4" /> {{ __('site.book.filter.filters') }}
                </button>
                <x-button type="submit" class="shrink-0">{{ __('site.book.filter.apply') }}</x-button>
            </div>

            <div x-show="open" x-cloak class="mt-4 grid gap-4 sm:grid-cols-2 lg:!grid lg:grid-cols-5">
                <label class="grid gap-1.5 text-sm font-medium text-ink">{{ __('site.course.stat_level') }}
                    <select name="class" class="{{ $field }}">
                        <option value="">{{ __('site.course.any_class') }}</option>
                        @foreach ($classOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['class'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-1.5 text-sm font-medium text-ink">{{ __('site.book.filter.format') }}
                    <select name="format" class="{{ $field }}">
                        <option value="">{{ __('site.book.filter.any_format') }}</option>
                        <option value="print" @selected($filters['format'] === 'print')>{{ __('site.book.formats.print') }}</option>
                        <option value="ebook" @selected($filters['format'] === 'ebook')>{{ __('site.book.formats.ebook') }}</option>
                    </select>
                </label>
                @if ($authors->count() > 1)
                    <label class="grid gap-1.5 text-sm font-medium text-ink">{{ __('site.book.filter.author') }}
                        <select name="author" class="{{ $field }}">
                            <option value="">{{ __('site.book.filter.any_author') }}</option>
                            @foreach ($authors as $author)
                                <option value="{{ $author->id }}" @selected($filters['author'] === $author->id)>{{ $author->translate('name') }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <label class="grid gap-1.5 text-sm font-medium text-ink">{{ __('site.book.filter.sort') }}
                    <select name="sort" class="{{ $field }}">
                        <option value="">{{ __('site.book.filter.sort_default') }}</option>
                        <option value="newest" @selected($filters['sort'] === 'newest')>{{ __('site.book.filter.sort_newest') }}</option>
                        <option value="price_asc" @selected($filters['sort'] === 'price_asc')>{{ __('site.book.filter.sort_price_asc') }}</option>
                        <option value="price_desc" @selected($filters['sort'] === 'price_desc')>{{ __('site.book.filter.sort_price_desc') }}</option>
                    </select>
                </label>
                <label class="flex items-end gap-2.5 pb-3 text-sm font-medium text-ink">
                    <input type="checkbox" name="discount" value="1" @checked($filters['discount']) class="size-4 rounded accent-[var(--accent)]">
                    {{ __('site.book.filter.on_discount') }}
                </label>
            </div>
        </form>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-2 text-sm text-ink-muted">
            <p>{{ __('site.book.filter.showing', ['shown' => Localization::digits($books->count()), 'total' => Localization::digits($total)]) }}</p>
            @if ($isFiltered)
                <a href="{{ Localization::route('books.index') }}" class="font-semibold text-accent-ink hover:underline">{{ __('site.book.filter.clear') }}</a>
            @endif
        </div>

        @if ($books->isEmpty())
            <div class="flex flex-col items-center gap-3 py-16 text-center">
                <x-mascot mood="think" class="h-24 w-auto text-ink" />
                <p class="text-ink-muted">{{ $isFiltered ? __('site.book.filter.none_found') : __('site.book.none') }}</p>
                @if ($isFiltered)
                    <x-button :href="Localization::route('books.index')" variant="secondary" size="sm">{{ __('site.book.filter.clear') }}</x-button>
                @endif
            </div>
        @else
            <div class="mt-5 grid grid-cols-2 gap-6 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($books as $book)
                    <x-site.book-card :book="$book" />
                @endforeach
            </div>
        @endif

        <x-site.track-order-card class="mt-14" />
    </div>
</x-layouts.app>
