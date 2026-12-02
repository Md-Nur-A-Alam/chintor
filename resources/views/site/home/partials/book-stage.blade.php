@use('App\Support\Localization')

{{--
    Hero visual for the book shop: the series' covers fanned out on a teal
    stage (they straighten up on hover, each a link to its book), with
    floating cards for courier delivery, instant e-books and real BdMO
    questions. Same pointer parallax as the teaching stage.
--}}
@php
    $depthStyle = fn (int $depth): string => "translate: calc(var(--px, 0) * {$depth}px) calc(var(--py, 0) * {$depth}px)";
    $cardClasses = 'absolute flex items-center gap-3 rounded-2xl bg-surface-raised/95 p-3 pr-4 text-left shadow-card ring-1 ring-line backdrop-blur transition-[translate] duration-300 ease-out';
    $count = $stageBooks->count();
@endphp

<div
    x-data="{
        x: 0,
        y: 0,
        move(event) {
            if (event.pointerType !== 'mouse' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const rect = this.$el.getBoundingClientRect();
            this.x = ((event.clientX - rect.left) / rect.width - 0.5).toFixed(3);
            this.y = ((event.clientY - rect.top) / rect.height - 0.5).toFixed(3);
        },
    }"
    x-on:pointermove="move($event)"
    x-on:pointerleave="x = 0; y = 0"
    x-bind:style="`--px: ${x}; --py: ${y}`"
    class="relative mx-auto w-full max-w-[32rem] px-4 sm:px-8"
>
    <div aria-hidden="true" class="absolute inset-6 rounded-[3rem] bg-[conic-gradient(from_200deg,var(--aurora-teal),var(--aurora-coral),var(--aurora-teal))] blur-3xl"></div>

    <div class="relative aspect-[4/5] overflow-hidden rounded-[2.5rem] bg-gradient-to-br from-teal-700 via-teal-800 to-teal-950 shadow-card ring-1 ring-white/10 sm:aspect-square">
        <div aria-hidden="true" class="absolute inset-0 bg-[linear-gradient(rgb(255_255_255/0.05)_1px,transparent_1px),linear-gradient(90deg,rgb(255_255_255/0.05)_1px,transparent_1px)] bg-[size:28px_28px]"></div>
        <div aria-hidden="true" class="absolute -right-16 -bottom-16 size-56 rounded-full bg-coral-500/30 blur-3xl"></div>

        <div class="absolute inset-x-0 top-[14%] bottom-[16%]" style="{{ $depthStyle(-8) }}">
            @foreach ($stageBooks as $index => $book)
                @php
                    $offset = $index - ($count - 1) / 2;
                    $rotate = $offset * 9;
                    $shift = $offset * 22;
                @endphp
                <a
                    href="{{ Localization::route('books.show', ['book' => $book]) }}"
                    class="group absolute top-0 left-1/2 h-full w-[44%] origin-bottom transition duration-500 ease-out hover:z-20 hover:-translate-y-3 hover:rotate-0"
                    style="transform: translateX(calc(-50% + {{ $shift }}%)) rotate({{ $rotate }}deg); z-index: {{ 10 - (int) abs($offset * 2) }}"
                    aria-label="{{ $book->translate('title') }}"
                >
                    <img src="{{ $book->cover_url }}" alt="" width="450" height="635" @if ($index === 0) fetchpriority="high" @endif class="h-full w-full rounded-lg object-cover shadow-[0_24px_40px_-12px_rgb(0_0_0/0.6)] ring-1 ring-black/10">
                </a>
            @endforeach
        </div>
    </div>

    <div class="{{ $cardClasses }} top-6 left-0 sm:-left-4" style="{{ $depthStyle(22) }}">
        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-accent-soft text-accent-ink"><x-icon name="target" class="size-5" /></span>
        <span>
            <span class="block text-sm font-bold text-ink">{{ __('site.home.book_stage.olympiad') }}</span>
            <span class="block text-xs text-ink-muted">{{ __('site.home.book_stage.olympiad_body') }}</span>
        </span>
    </div>

    <div class="{{ $cardClasses }} bottom-[14%] -left-2 hidden sm:-left-8 sm:flex" style="{{ $depthStyle(30) }}">
        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-soft text-brand"><x-icon name="truck" class="size-5" /></span>
        <span>
            <span class="block text-sm font-bold text-ink">{{ __('site.home.book_stage.courier') }}</span>
            <span class="block text-xs text-ink-muted">{{ __('site.home.book_stage.courier_body') }}</span>
        </span>
    </div>

    <div class="{{ $cardClasses }} right-0 -bottom-4 sm:right-2" style="{{ $depthStyle(14) }}">
        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-accent text-on-accent shadow-glow"><x-icon name="monitor" class="size-5" /></span>
        <span>
            <span class="block text-sm font-bold text-ink">{{ __('site.home.book_stage.ebook') }}</span>
            <span class="block text-xs text-ink-muted">{{ __('site.home.book_stage.ebook_body') }}</span>
        </span>
    </div>
</div>
