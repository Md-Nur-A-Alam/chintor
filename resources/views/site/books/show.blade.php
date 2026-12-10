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
    @php
        $reviewCount = $reviews->count();
        $reviewAverage = $reviewCount > 0 ? round($reviews->avg('rating'), 1) : null;
        $sold = $book->is_bundle ? 0 : $book->copiesSold();
        $highlights = $book->translate('highlights') ?? [];
        $learnings = $book->translate('learnings') ?? [];
        $audience = $book->translate('audience') ?? [];
        $previewPdf = $book->previewPdfUrl();
        $hasPreview = $samplePages !== [] || $previewPdf !== null;
        $hasWhy = $highlights !== [] || $learnings !== [] || $audience !== [];
        $hasDetails = $book->translate('description') || $contents !== [] || ($book->is_bundle && $book->bundleItems->isNotEmpty());
    @endphp

    {{-- First screen: what the book is, who wrote it, what people say, the price and the buy button. --}}
    <section class="container-page grid items-start gap-6 py-6 sm:gap-8 lg:grid-cols-[14rem_1fr] lg:py-10 xl:grid-cols-[16rem_1fr_22rem]">
        <div class="mx-auto w-full max-w-[9.5rem] sm:max-w-[14rem] lg:max-w-none xl:col-start-1 xl:row-span-2 xl:row-start-1">
            <div class="animate-pop overflow-hidden rounded-[1.25rem] bg-surface-muted shadow-card ring-1 ring-line">
                @if ($book->cover_url)
                    <img src="{{ $book->cover_url }}" alt="{{ $book->translate('title') }}" class="w-full object-cover" width="600" height="848" fetchpriority="high">
                @else
                    <div class="grid aspect-[3/4] place-items-center bg-gradient-to-br from-teal-700 to-teal-950 p-8 text-center text-2xl font-bold text-white">{{ $book->translate('title') }}</div>
                @endif
            </div>
        </div>

        <div class="xl:col-start-2 xl:row-start-1">
            @if ($sellsCourses && $book->program)
                <a href="{{ Localization::route('programs.show', ['program' => $book->program]) }}" class="text-sm font-semibold text-accent-ink hover:underline">{{ $book->program->translate('name') }}</a>
            @endif
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-balance text-ink sm:text-4xl">{{ $book->translate('title') }}</h1>
            @if ($book->translate('subtitle'))
                <p class="mt-1.5 text-lg text-ink-muted">{{ $book->translate('subtitle') }}</p>
            @endif
            <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-muted">
                @if ($book->authors->isNotEmpty())
                    <span>{{ __('site.book.by', ['authors' => $book->authors->map->translate('name')->join(', ')]) }}</span>
                @endif
                @if ($reviewAverage !== null)
                    <a href="#reviews" class="inline-flex items-center gap-1.5 font-semibold text-ink hover:underline">
                        <span class="text-amber-500" aria-hidden="true">★</span>{{ Localization::digits($reviewAverage) }}
                        <span class="font-normal text-ink-muted">({{ __('site.review.count', ['count' => Localization::digits($reviewCount)]) }})</span>
                    </a>
                @else
                    <a href="#reviews" class="hover:underline">{{ __('site.book.rating_none') }}</a>
                @endif
                @if ($sold >= 10)
                    <span class="font-semibold text-ink">{{ __('site.book.sold', ['count' => Localization::digits($sold)]) }}</span>
                @endif
            </p>

            <ul class="mt-3 flex flex-wrap gap-2 text-sm">
                @if ($book->class_from)
                    <li class="rounded-full bg-brand-soft px-3 py-1 font-semibold text-brand">{{ __('site.course.class_range', ['from' => Localization::digits($book->class_from), 'to' => Localization::digits($book->class_to ?? $book->class_from)]) }}</li>
                @endif
                @if ($book->pages)
                    <li class="rounded-full bg-surface px-3 py-1 text-ink-muted ring-1 ring-line">{{ __('site.book.pages', ['count' => Localization::digits($book->pages)]) }}</li>
                @endif
                @if ($book->edition)
                    <li class="rounded-full bg-surface px-3 py-1 text-ink-muted ring-1 ring-line">{{ $book->edition }}</li>
                @endif
                @if ($book->isbn)
                    <li class="rounded-full bg-surface px-3 py-1 text-ink-muted ring-1 ring-line">ISBN {{ $book->isbn }}</li>
                @endif
            </ul>

            @if ($book->translate('description'))
                <p class="mt-4 line-clamp-3 leading-relaxed text-ink-muted">{{ $book->translate('description') }}</p>
                @if ($hasDetails)
                    <a href="#details" class="mt-1 inline-block text-sm font-semibold text-accent-ink hover:underline">{{ __('site.book.read_more') }}</a>
                @endif
            @endif
        </div>

        <aside class="lg:col-span-2 xl:sticky xl:top-24 xl:col-span-1 xl:col-start-3 xl:row-span-2 xl:row-start-1">
            {{-- One buy box: switch between the formats on sale --}}
            @if ($formats === [])
                <p class="rounded-2xl bg-surface-muted p-5 font-semibold text-accent-ink">{{ __('site.book.out_of_stock') }}</p>
            @else
                <div x-data="{ format: @js($formats[0]->value) }" class="rounded-[1.25rem] bg-surface p-4 shadow-card ring-1 ring-line sm:p-5">
                    @if (count($formats) > 1)
                        <div role="tablist" class="grid grid-cols-2 gap-1 rounded-full bg-surface-muted p-1 ring-1 ring-line">
                            @foreach ($formats as $format)
                                <button
                                    type="button"
                                    role="tab"
                                    x-on:click="format = @js($format->value)"
                                    x-bind:aria-selected="format === @js($format->value)"
                                    x-bind:class="format === @js($format->value) ? 'bg-surface-raised text-ink shadow-card' : 'text-ink-muted hover:text-ink'"
                                    class="inline-flex min-h-10 cursor-pointer items-center justify-center gap-2 rounded-full px-3 text-sm font-semibold transition"
                                >
                                    <x-icon :name="$format === BookFormat::Ebook ? 'monitor' : 'book'" class="size-4" />
                                    {{ __("site.book.formats.{$format->value}") }}
                                </button>
                            @endforeach
                        </div>
                    @endif

                    @foreach ($formats as $format)
                        @php($prices = $book->pricesFor($format))
                        <div x-show="format === @js($format->value)" @unless ($loop->first) x-cloak @endunless @class(['mt-4' => count($formats) > 1])>
                            <x-price :regular="$prices['regular']" :discounted="$prices['discounted']" size="lg" />
                            @if ($endsAt = $book->discountEndsAt($format))
                                <x-site.countdown :ends-at="$endsAt" class="mt-3" />
                            @endif
                            <x-button :href="Localization::route('orders.create', ['book' => $book, 'format' => $format->value])" class="mt-4 w-full">
                                {{ __("site.book.buy.{$format->value}") }} <x-icon name="arrow-right" class="size-4" />
                            </x-button>
                            <p class="mt-3 text-sm text-ink-muted">{{ __("site.book.format_notes.{$format->value}") }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            <ul class="mt-4 grid gap-2 text-sm text-ink-muted">
                @foreach (['truck' => 'trust_delivery', 'shield' => 'trust_payment', 'users' => 'trust_authors'] as $icon => $key)
                    <li class="flex items-center gap-2"><x-icon :name="$icon" class="size-4 shrink-0 text-brand" /> {{ __("site.book.{$key}") }}</li>
                @endforeach
            </ul>
        </aside>
        @if ($hasWhy)
            <div class="grid gap-4 lg:col-span-2 xl:col-span-1 xl:col-start-2 xl:row-start-2">
                <h2 class="text-2xl font-bold text-ink">{{ __('site.book.why') }}</h2>
                @foreach (['highlights' => $highlights, 'learnings' => $learnings, 'audience' => $audience] as $key => $items)
                    @if ($items !== [])
                        <div class="rounded-[1.25rem] bg-surface p-5 ring-1 ring-line">
                            <h3 class="font-bold text-ink">{{ __("site.book.{$key}") }}</h3>
                            <ul class="mt-3 grid gap-2.5">
                                @foreach ($items as $item)
                                    <li class="flex gap-2.5 text-ink-muted"><x-icon name="check" class="mt-1 size-4 shrink-0 text-brand" /> <span>{{ $item }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif
    </section>


    {{-- Details run full width; the pages inside the book sit beside them instead of leaving a blank column. --}}
    <div id="details" @class(['container-page grid grid-cols-1 gap-10 pb-14', 'lg:grid-cols-[1fr_21rem]' => $hasPreview])>
        <div class="min-w-0">
            @if ($book->is_bundle && $book->bundleItems->isNotEmpty())
                <section>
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
                <section id="about" class="mt-10 first:mt-0">
                    <h2 class="text-2xl font-bold text-ink">{{ __('site.book.about') }}</h2>
                    <div class="mt-3 leading-relaxed text-ink-muted">{!! nl2br(e($book->translate('description'))) !!}</div>
                </section>
            @endif

            @if ($contents !== [])
                <section class="mt-10 first:mt-0">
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

        @if ($hasPreview)
            <aside id="preview" x-data="{ pdf: false }" class="lg:sticky lg:top-28 lg:self-start">
                <h2 class="text-xl font-bold text-ink">{{ __('site.book.look_inside') }}</h2>
                @if ($previewPdf)
                    <button type="button" x-on:click="pdf = true" class="mt-3 inline-flex min-h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-full bg-brand px-5 text-sm font-semibold text-brand-ink hover:opacity-90">
                        <x-icon name="book" class="size-4" /> {{ __('site.book.preview_pdf') }}
                    </button>
                    <div x-show="pdf" x-cloak x-on:keydown.escape.window="pdf = false" class="fixed inset-0 z-50 grid place-items-center bg-black/70 p-3" role="dialog" aria-modal="true">
                        <div x-on:click.outside="pdf = false" class="flex h-[88vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-surface shadow-card">
                            <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-2.5">
                                <p class="font-bold text-ink">{{ $book->translate('title') }}</p>
                                <button type="button" x-on:click="pdf = false" class="cursor-pointer rounded-full px-3 py-1 text-sm font-semibold text-ink ring-1 ring-line-strong ring-inset">{{ __('site.book.close') }}</button>
                            </div>
                            <template x-if="pdf"><iframe src="{{ $previewPdf }}#toolbar=0&navpanes=0" title="{{ __('site.book.look_inside') }}" class="w-full flex-1"></iframe></template>
                        </div>
                    </div>
                @endif
                @if ($samplePages !== [])
                    <div class="mt-3 grid grid-cols-3 gap-2 lg:grid-cols-2">
                        @foreach ($samplePages as $pageUrl)
                            <a href="{{ $pageUrl }}" target="_blank" rel="noopener" class="block aspect-[3/4] overflow-hidden rounded-xl bg-surface ring-1 ring-line transition hover:ring-line-strong">
                                <img src="{{ $pageUrl }}" alt="" loading="lazy" class="size-full object-cover object-top">
                            </a>
                        @endforeach
                    </div>
                @endif
            </aside>
        @endif
    </div>
</x-layouts.app>
