@use('App\Enums\BookFormat')
@use('App\Support\Localization')

{{--
    Book page: cover, look-inside pages, the formats on sale (printed copy
    and/or e-book, each with its price and buy button), a bundle's volumes,
    description and contents.
--}}
@php
    $samplePages = $book->sample_pages ?? [];
    $contents = $book->translate('table_of_contents') ?? [];
    $formats = $book->availableFormats();
    $sellsCourses = $siteFeatures->enabled('courses');
@endphp

<x-layouts.app :title="$book->translate('seo_title') ?: $book->translate('title')" :description="$book->translate('seo_description') ?: $book->translate('description')" :image="$book->cover_url ? url($book->cover_url) : null">
    @php
        $offers = collect($formats)->map(fn ($format) => [
            '@type' => 'Offer',
            'price' => $book->pricesFor($format)['discounted'] ?: $book->pricesFor($format)['regular'],
            'priceCurrency' => 'BDT',
            'availability' => 'https://schema.org/InStock',
            'itemOffered' => ['@type' => 'Book', 'bookFormat' => $format === BookFormat::Ebook ? 'https://schema.org/EBook' : 'https://schema.org/Hardcover'],
            'url' => Localization::route('books.show', ['book' => $book]),
        ])->values()->all();
        $bookSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Book',
            'name' => $book->translate('title'),
            'description' => $book->translate('description'),
            'image' => $book->cover_url,
            'isbn' => $book->isbn,
            'numberOfPages' => $book->pages,
            'inLanguage' => 'bn',
            'author' => $book->authors->map(fn ($author) => ['@type' => 'Person', 'name' => $author->translate('name')])->all() ?: null,
            'offers' => $offers ?: null,
            'aggregateRating' => $reviews->count() > 0 ? ['@type' => 'AggregateRating', 'ratingValue' => round($reviews->avg('rating'), 1), 'reviewCount' => $reviews->count()] : null,
        ]);
    @endphp
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode($bookSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    </x-slot:head>
    <div class="container-page grid gap-10 py-10 lg:grid-cols-[24rem_1fr] lg:py-14">
        <div class="lg:sticky lg:top-28 lg:self-start">
            <div class="animate-pop overflow-hidden rounded-[1.5rem] bg-surface-muted shadow-card ring-1 ring-line">
                @if ($book->cover_url)
                    <img src="{{ $book->cover_url }}" alt="{{ $book->translate('title') }}" class="w-full object-cover" width="600" height="848" fetchpriority="high">
                @else
                    <div class="grid aspect-[3/4] place-items-center bg-gradient-to-br from-teal-700 to-teal-950 p-8 text-center text-2xl font-bold text-white">{{ $book->translate('title') }}</div>
                @endif
            </div>

            @if ($samplePages !== [])
                <div class="mt-6">
                    <h2 class="font-semibold text-ink">{{ __('site.book.look_inside') }}</h2>
                    <div class="mt-3 grid grid-cols-4 gap-2">
                        @foreach ($samplePages as $pageUrl)
                            <a href="{{ $pageUrl }}" target="_blank" rel="noopener" class="block aspect-[3/4] overflow-hidden rounded-xl bg-surface ring-1 ring-line transition hover:ring-line-strong">
                                <img src="{{ $pageUrl }}" alt="" loading="lazy" class="size-full object-cover object-top">
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div>
            @if ($sellsCourses && $book->program)
                <a href="{{ Localization::route('programs.show', ['program' => $book->program]) }}" class="text-sm font-semibold text-accent-ink hover:underline">{{ $book->program->translate('name') }}</a>
            @endif
            <h1 class="mt-2 text-4xl font-bold tracking-tight text-balance text-ink">{{ $book->translate('title') }}</h1>
            @if ($book->translate('subtitle'))
                <p class="mt-2 text-xl text-ink-muted">{{ $book->translate('subtitle') }}</p>
            @endif
            @if ($book->authors->isNotEmpty())
                <p class="mt-3 text-ink-muted">{{ __('site.book.by', ['authors' => $book->authors->map->translate('name')->join(', ')]) }}</p>
            @endif

            <ul class="mt-5 flex flex-wrap gap-2 text-sm">
                @if ($book->class_from)
                    <li class="rounded-full bg-brand-soft px-3 py-1.5 font-semibold text-brand">{{ __('site.course.class_range', ['from' => Localization::digits($book->class_from), 'to' => Localization::digits($book->class_to ?? $book->class_from)]) }}</li>
                @endif
                @if ($book->pages)
                    <li class="rounded-full bg-surface px-3 py-1.5 text-ink-muted ring-1 ring-line">{{ __('site.book.pages', ['count' => Localization::digits($book->pages)]) }}</li>
                @endif
                @if ($book->edition)
                    <li class="rounded-full bg-surface px-3 py-1.5 text-ink-muted ring-1 ring-line">{{ $book->edition }}</li>
                @endif
                @if ($book->isbn)
                    <li class="rounded-full bg-surface px-3 py-1.5 text-ink-muted ring-1 ring-line">ISBN {{ $book->isbn }}</li>
                @endif
            </ul>

            {{-- Formats on sale --}}
            @if ($formats === [])
                <p class="mt-8 rounded-2xl bg-surface-muted p-5 font-semibold text-accent-ink">{{ __('site.book.out_of_stock') }}</p>
            @else
                <div @class(['mt-8 grid gap-4', 'sm:grid-cols-2' => count($formats) > 1])>
                    @foreach ($formats as $format)
                        @php($prices = $book->pricesFor($format))
                        <div @class([
                            'flex flex-col rounded-[1.5rem] p-6 shadow-card ring-1',
                            'bg-surface ring-line' => $format === BookFormat::Print,
                            'bg-brand-soft ring-brand/30' => $format === BookFormat::Ebook,
                        ])>
                            <p class="flex items-center gap-2 font-bold text-ink">
                                <x-icon :name="$format === BookFormat::Ebook ? 'monitor' : 'book'" class="size-5 text-accent-ink" />
                                {{ __("site.book.formats.{$format->value}") }}
                            </p>
                            <x-price class="mt-3" :regular="$prices['regular']" :discounted="$prices['discounted']" size="lg" />
                            @if ($endsAt = $book->discountEndsAt($format))
                                <x-site.countdown :ends-at="$endsAt" :starts-at="$book->discountStartsAt($format)" :after-price="$prices['regular']" class="mt-4" />
                            @endif
                            <p class="mt-3 flex-1 text-sm text-ink-muted">{{ __("site.book.format_notes.{$format->value}") }}</p>
                            <x-button :href="Localization::route('orders.create', ['book' => $book, 'format' => $format->value])" :variant="$loop->first ? 'primary' : 'brand'" class="mt-5 w-full">
                                {{ __("site.book.buy.{$format->value}") }} <x-icon name="arrow-right" class="size-4" />
                            </x-button>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- A bundle's volumes --}}
            @if ($book->is_bundle && $book->bundleItems->isNotEmpty())
                <section class="mt-10">
                    <h2 class="text-2xl font-bold text-ink">{{ __('site.book.bundle_contents', ['count' => Localization::digits($book->bundleItems->count())]) }}</h2>
                    <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
                        @foreach ($book->bundleItems as $volume)
                            <a href="{{ Localization::route('books.show', ['book' => $volume]) }}" class="group block">
                                @if ($volume->cover_url)
                                    <img src="{{ $volume->cover_url }}" alt="{{ $volume->translate('title') }}" loading="lazy" class="aspect-[3/4] w-full rounded-xl object-cover shadow-card ring-1 ring-line transition group-hover:-translate-y-1">
                                @endif
                                <span class="mt-2 block text-sm font-semibold text-ink group-hover:text-accent-ink">{{ $volume->translate('subtitle') ?: $volume->translate('title') }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($book->translate('description'))
                <section class="mt-10">
                    <h2 class="text-2xl font-bold text-ink">{{ __('site.book.about') }}</h2>
                    <div class="mt-3 leading-relaxed text-ink-muted">{!! nl2br(e($book->translate('description'))) !!}</div>
                </section>
            @endif

            @if ($contents !== [])
                <section class="mt-10">
                    <h2 class="text-2xl font-bold text-ink">{{ __('site.book.contents') }}</h2>
                    <ol class="mt-4 grid gap-2 sm:grid-cols-2">
                        @foreach ($contents as $index => $chapter)
                            <li class="flex gap-3 rounded-xl bg-surface px-4 py-3 ring-1 ring-line">
                                <span class="font-bold text-accent-ink">{{ Localization::digits($index + 1) }}.</span>
                                <span class="text-ink">{{ $chapter }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            @include('site.books.partials.reviews')

            <section class="mt-10 flex flex-col items-start gap-4 rounded-[1.5rem] bg-teal-900 p-6 text-white sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-lg font-bold">{{ __('site.book.olympiad_cta_title') }}</p>
                    <p class="mt-1 text-sm text-teal-100">{{ __('site.book.olympiad_cta_body') }}</p>
                </div>
                <x-button :href="Localization::route('olympiad.index')" class="shrink-0">{{ __('site.nav.olympiad') }} <x-icon name="arrow-right" class="size-4" /></x-button>
            </section>
        </div>
    </div>
</x-layouts.app>
