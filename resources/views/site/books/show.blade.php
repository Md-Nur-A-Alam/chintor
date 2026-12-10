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

    @php
        $videoSlides = array_map(fn (string $id): array => ['type' => 'video', 'id' => $id, 'src' => \App\Support\YouTube::thumbnailUrl($id), 'embed' => \App\Support\YouTube::embedUrl($id), 'watch' => \App\Support\YouTube::watchUrl($id)], $book->previewVideoIds());
        $toImage = fn (string $src): array => ['type' => 'image', 'src' => $src];
        $slides = array_values([
            ...($book->cover_url ? [$toImage($book->cover_url)] : []),
            ...$videoSlides,
            ...array_map($toImage, array_values(array_filter($samplePages))),
        ]);
        $rowSpan = $hasWhy ? 'lg:row-span-3' : 'lg:row-span-2';
    @endphp

    {{-- Gallery on the left, details beneath it, and the whole buy box sticks on the right while the page scrolls. --}}
    <div class="container-page grid grid-cols-1 items-start gap-x-8 gap-y-8 py-6 lg:grid-cols-[minmax(0,1fr)_21rem] lg:py-10">
        <section class="grid grid-cols-1 gap-6 sm:gap-8 md:grid-cols-[minmax(0,24rem)_minmax(0,1fr)] lg:col-start-1 lg:row-start-1">
            <div
                x-data="{
                    i: 0,
                    slides: @js($slides),
                    zoom: false,
                    playing: false,
                    ox: 50,
                    oy: 50,
                    pdf: false,
                    canHover: window.matchMedia('(hover: hover)').matches,
                    move(event) {
                        if (! this.canHover) { return; }
                        const box = event.currentTarget.getBoundingClientRect();
                        this.ox = ((event.clientX - box.left) / box.width) * 100;
                        this.oy = ((event.clientY - box.top) / box.height) * 100;
                        this.zoom = true;
                    },
                    step(by) { this.zoom = false; this.playing = false; this.i = (this.i + by + this.slides.length) % this.slides.length; },
                }"
                class="mx-auto w-full max-w-sm md:max-w-none"
            >
                <div class="relative aspect-[3/4] overflow-hidden rounded-[1.25rem] bg-surface-muted shadow-card ring-1 ring-line">
                    @if ($slides === [])
                        <div class="grid size-full place-items-center bg-gradient-to-br from-teal-700 to-teal-950 p-8 text-center text-2xl font-bold text-white">{{ $book->translate('title') }}</div>
                    @else
                        <div x-show="slides[i].type === 'image'" class="size-full md:cursor-zoom-in" x-on:mousemove="move($event)" x-on:mouseleave="zoom = false">
                            <img
                                src="{{ $slides[0]['src'] }}"
                                alt="{{ $book->translate('title') }}"
                                fetchpriority="high"
                                x-bind:src="slides[i].type === 'image' ? slides[i].src : slides[0].src"
                                x-bind:class="i === 0 ? '' : 'bg-white !object-contain'"
                                x-bind:style="zoom ? `transform: scale(2); transform-origin: ${ox}% ${oy}%` : 'transform: none'"
                                class="size-full select-none object-cover"
                                draggable="false"
                            >
                        </div>
                        @if ($videoSlides !== [])
                            <div x-show="slides[i].type === 'video'" x-cloak class="grid size-full place-items-center bg-black">
                                <template x-if="slides[i].type === 'video' && ! playing">
                                    <button type="button" x-on:click="playing = true" class="group relative size-full cursor-pointer" aria-label="{{ __('site.book.play_video') }}">
                                        <img x-bind:src="slides[i].src" alt="" class="size-full object-cover opacity-90" draggable="false">
                                        <span class="absolute inset-0 grid place-items-center">
                                            <span class="grid size-16 place-items-center rounded-full bg-brand text-brand-ink shadow-card transition group-hover:scale-110">
                                                <svg viewBox="0 0 24 24" class="size-7 translate-x-0.5" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                            </span>
                                        </span>
                                    </button>
                                </template>
                                <template x-if="slides[i].type === 'video' && playing">
                                    <div class="flex size-full flex-col">
                                        <iframe x-bind:src="slides[i].embed" title="{{ $book->translate('title') }}" allow="accelerometer; autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen class="min-h-0 w-full flex-1"></iframe>
                                        <a x-bind:href="slides[i].watch" target="_blank" rel="noopener" class="bg-black px-3 py-2 text-center text-xs font-semibold text-white hover:underline">{{ __('site.book.watch_on_youtube') }}</a>
                                    </div>
                                </template>
                            </div>
                        @endif
                    @endif

                    @if (count($slides) > 1)
                        <button type="button" x-on:click="step(-1)" class="absolute top-1/2 left-2 z-10 grid size-10 -translate-y-1/2 cursor-pointer place-items-center rounded-full bg-surface/90 text-ink shadow-card ring-1 ring-line hover:bg-surface" aria-label="{{ __('site.book.prev_page') }}">
                            <x-icon name="arrow-right" class="size-5 rotate-180" />
                        </button>
                        <button type="button" x-on:click="step(1)" class="absolute top-1/2 right-2 z-10 grid size-10 -translate-y-1/2 cursor-pointer place-items-center rounded-full bg-surface/90 text-ink shadow-card ring-1 ring-line hover:bg-surface" aria-label="{{ __('site.book.next_page') }}">
                            <x-icon name="arrow-right" class="size-5" />
                        </button>
                    @endif
                </div>

                @if (count($slides) > 1)
                    <div class="mt-3 grid grid-cols-6 gap-2">
                        @foreach ($slides as $n => $src)
                            <button
                                type="button"
                                x-on:click="zoom = false; playing = false; i = {{ $n }}"
                                x-bind:class="i === {{ $n }} ? 'ring-2 ring-brand' : 'ring-1 ring-line opacity-70 hover:opacity-100'"
                                aria-label="{{ $src['type'] === 'video' ? __('site.book.play_video') : ($n === 0 ? $book->translate('title') : __('site.book.look_inside').' '.Localization::digits($n)) }}"
                                class="relative aspect-[3/4] cursor-pointer overflow-hidden rounded-lg bg-white"
                            >
                                <img src="{{ $src['src'] }}" alt="" loading="lazy" draggable="false" class="pointer-events-none size-full object-cover object-top">
                                @if ($src['type'] === 'video')
                                    <span class="absolute inset-0 grid place-items-center bg-black/30"><span class="grid size-8 place-items-center rounded-full bg-brand text-brand-ink"><svg viewBox="0 0 24 24" class="size-4 translate-x-px" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></span></span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                @endif

                @if ($previewPdf)
                    <button type="button" x-on:click="pdf = true" class="mt-4 inline-flex min-h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-full bg-brand px-5 text-sm font-semibold text-brand-ink hover:opacity-90">
                        <x-icon name="book" class="size-4" /> {{ __('site.book.preview_pdf') }}
                    </button>
                    <template x-teleport="body">
                        <div x-show="pdf" x-cloak x-on:keydown.escape.window="pdf = false" class="fixed inset-0 z-[100] grid place-items-center bg-black/70 p-3" role="dialog" aria-modal="true">
                            <div x-on:click.outside="pdf = false" class="flex h-[90dvh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-surface shadow-card">
                                <div class="flex shrink-0 items-center justify-between gap-3 border-b border-line px-4 py-2.5">
                                    <p class="truncate font-bold text-ink">{{ $book->translate('title') }}</p>
                                    <button type="button" x-on:click="pdf = false" class="shrink-0 cursor-pointer rounded-full px-3 py-1 text-sm font-semibold text-ink ring-1 ring-line-strong ring-inset">{{ __('site.book.close') }}</button>
                                </div>
                                <template x-if="pdf"><iframe src="{{ $previewPdf }}#toolbar=0&navpanes=0" title="{{ __('site.book.look_inside') }}" class="w-full min-h-0 flex-1"></iframe></template>
                            </div>
                        </div>
                    </template>
                @endif
            </div>

        <div class="flex min-w-0 flex-col">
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
                <div
                    x-data="{
                        more: false,
                        atEnd: false,
                        check() {
                            const box = this.$refs.box;
                            this.more = box.scrollHeight > box.clientHeight + 4;
                            this.atEnd = box.scrollTop + box.clientHeight >= box.scrollHeight - 4;
                        },
                        scrollMore() { this.$refs.box.scrollBy({ top: this.$refs.box.clientHeight * 0.8, behavior: 'smooth' }); },
                    }"
                    x-init="$nextTick(() => check())"
                    x-on:resize.window="check()"
                    class="mt-4 flex min-h-0 flex-1 flex-col"
                >
                    <div class="relative md:min-h-40 md:flex-1">
                        <div x-ref="box" x-on:scroll.passive="check()" class="max-h-64 overflow-y-auto pr-2 leading-relaxed text-ink-muted md:absolute md:inset-0 md:max-h-none">{!! nl2br(e($book->translate('description'))) !!}</div>
                        <div x-show="more && ! atEnd" x-cloak class="pointer-events-none absolute inset-x-0 bottom-0 h-10 bg-gradient-to-t from-canvas to-transparent"></div>
                    </div>
                    <button type="button" x-show="more && ! atEnd" x-cloak x-on:click="scrollMore()" class="mt-1 cursor-pointer self-start text-sm font-semibold text-accent-ink hover:underline">{{ __('site.book.read_more') }}</button>
                </div>
            @endif
        </div>

        </section>

        <aside class="lg:sticky lg:top-24 lg:col-start-2 lg:row-start-1 lg:self-start {{ $rowSpan }}">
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
            <section class="lg:col-start-1 lg:row-start-2">
                <h2 class="text-2xl font-bold text-ink">{{ __('site.book.why') }}</h2>
                <div class="mt-4 grid gap-4 md:grid-cols-3">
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
            </section>
        @endif

        <div id="details" class="min-w-0 lg:col-start-1">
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
    </div>
</x-layouts.app>
