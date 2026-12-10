@use('App\Enums\BookFormat')
@use('App\Support\Localization')
@use('App\Support\Money')

@props([
    'book',
])

@php
    $url = Localization::route('books.show', ['book' => $book]);
@endphp

<article class="group flex flex-col">
    <a href="{{ $url }}" class="relative block aspect-[3/4] overflow-hidden rounded-2xl bg-surface-muted shadow-card ring-1 ring-line transition duration-200 group-hover:-translate-y-1">
        @if ($book->cover_url)
            <img src="{{ $book->cover_url }}" alt="{{ $book->translate('title') }}" loading="lazy" decoding="async" width="300" height="400" class="size-full object-cover">
        @else
            <div class="grid size-full place-items-center bg-gradient-to-br from-teal-700 to-teal-950 p-6 text-center">
                <span class="text-lg font-bold text-white">{{ $book->translate('title') }}</span>
            </div>
        @endif

        @if ($book->is_bundle)
            <span class="absolute top-3 left-3 rounded-full bg-accent px-2.5 py-1 text-xs font-bold text-on-accent shadow-glow">{{ __('site.book.bundle_badge') }}</span>
        @elseif ($book->availableFormats() === [])
            <span class="absolute top-3 left-3 rounded-full bg-surface px-2.5 py-1 text-xs font-semibold text-accent-ink">{{ __('site.book.out_of_stock') }}</span>
        @endif
    </a>

    <div class="mt-4 flex flex-1 flex-col gap-1">
        <h3 class="font-bold text-ink"><a href="{{ $url }}" class="hover:text-accent-ink">{{ $book->translate('title') }}</a></h3>
        @if ($book->translate('subtitle'))
            <p class="text-sm text-ink-muted">{{ $book->translate('subtitle') }}</p>
        @endif
        @if ($book->authors->isNotEmpty())
            <p class="text-sm text-ink-subtle">{{ $book->authors->map->translate('name')->join(', ') }}</p>
        @endif
        <div class="mt-auto pt-2">
            @if ($book->sells_print)
                <x-price :regular="$book->regular_price" :discounted="$book->pricesFor(BookFormat::Print)['discounted']" size="sm" />
                @if ($endsAt = $book->discountEndsAt(BookFormat::Print))
                    <x-site.countdown :ends-at="$endsAt" compact class="mt-2" />
                @endif
            @endif
            @if ($book->sellsEbook())
                <p class="mt-1 text-xs font-semibold text-brand">{{ __('site.book.ebook_from', ['price' => Money::taka($book->priceFor(BookFormat::Ebook))]) }}</p>
            @endif
        </div>
    </div>
</article>
