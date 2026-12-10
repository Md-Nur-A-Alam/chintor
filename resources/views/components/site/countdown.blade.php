@props([
    'endsAt',
    'compact' => false,
])

{{--
    Live "time left" for a limited-time discount. It counts down against the
    server's clock (the offset is measured on page load), so changing the
    phone's clock does not extend the offer. When it reaches zero the page
    reloads once and the regular price shows.

    The compact form (book cards, checkout) stays calm. The default form (book
    page) is a slim one-line strip with small flip cards for minutes and
    seconds; it turns warmer in the last day and pulses in the last hour. It
    is kept small on purpose: the book and its details come first.
--}}
@php
    $units = [
        ['days', __('site.countdown.days'), false],
        ['hours', __('site.countdown.hours'), false],
        ['minutes', __('site.countdown.minutes'), true],
        ['seconds', __('site.countdown.seconds'), true],
    ];
@endphp

@once
    <style>
                .cd-flip { position: relative; width: 100%; aspect-ratio: 5 / 6; perspective: 320px; container-type: inline-size; font-weight: 800; font-variant-numeric: tabular-nums; }
        .cd-flip > div { position: absolute; left: 0; right: 0; height: 50%; overflow: hidden; background: var(--cd-bg); color: var(--cd-fg); transition: background-color .6s; }
        .cd-flip > div > span { position: absolute; left: 0; right: 0; height: 200%; display: flex; align-items: center; justify-content: center; font-size: 52cqw; line-height: 1; }
        .cd-flip .t, .cd-flip .ft { top: 0; border-radius: .4rem .4rem 0 0; }
        .cd-flip .b, .cd-flip .fb { bottom: 0; border-radius: 0 0 .4rem .4rem; }
        .cd-flip .t > span, .cd-flip .ft > span { top: 0; }
        .cd-flip .b > span, .cd-flip .fb > span { bottom: 0; }
        .cd-flip .ft { transform-origin: bottom; backface-visibility: hidden; animation: cd-down .28s ease-in forwards; z-index: 2; }
        .cd-flip .fb { transform-origin: top; backface-visibility: hidden; transform: rotateX(90deg); animation: cd-up .28s .28s ease-out forwards; z-index: 2; }
        .cd-flip::after { content: ''; position: absolute; left: 0; right: 0; top: calc(50% - 1px); height: 2px; background: rgba(0, 0, 0, .35); z-index: 3; }
        @keyframes cd-down { to { transform: rotateX(-90deg); } }
        @keyframes cd-up { to { transform: rotateX(0); } }
        .cd-dot { width: .5rem; height: .5rem; border-radius: 9999px; background: currentColor; animation: cd-blink 1.2s ease-in-out infinite; flex: none; }
        @keyframes cd-blink { 50% { opacity: .25; transform: scale(.7); } }
        @keyframes cd-pulse { 50% { transform: scale(1.06); } }
        .cd-box[data-level="calm"] { --cd-bg: var(--brand); --cd-fg: var(--brand-ink); }
        .cd-box[data-level="warm"], .cd-box[data-level="hot"] { --cd-bg: var(--accent); --cd-fg: #fff; }
        .cd-box[data-level="hot"] .cd-pulse { animation: cd-pulse 1s ease-in-out infinite; }
        @media (prefers-reduced-motion: reduce) {
            .cd-flip .ft, .cd-flip .fb { display: none; }
            .cd-box .cd-pulse, .cd-dot { animation: none !important; }
        }
    </style>
@endonce

<div
    x-data="{
        end: {{ $endsAt->getTimestampMs() }},
        offset: {{ now()->getTimestampMs() }} - Date.now(),
        left: 0,
        locale: @js(app()->getLocale() === 'bn' ? 'bn-BD' : 'en-US'),
        timer: null,
        init() {
            this.tick();
            this.timer = setInterval(() => this.tick(), 1000);
        },
        tick() {
            this.left = Math.max(0, Math.floor((this.end - (Date.now() + this.offset)) / 1000));
            if (this.left === 0) {
                clearInterval(this.timer);
                const last = Number(sessionStorage.getItem('discount-reload') || 0);
                if (Date.now() - last > 15000) {
                    sessionStorage.setItem('discount-reload', Date.now());
                    setTimeout(() => location.reload(), 1200);
                }
            }
        },
        n(value) { return Number(value).toLocaleString(this.locale, { minimumIntegerDigits: 2, useGrouping: false }); },
        get days() { return Math.floor(this.left / 86400); },
        get hours() { return Math.floor((this.left % 86400) / 3600); },
        get minutes() { return Math.floor((this.left % 3600) / 60); },
        get seconds() { return this.left % 60; },
        get urgent() { return this.left < 86400; },
        get level() { return this.left < 3600 ? 'hot' : (this.left < 86400 ? 'warm' : 'calm'); },
    }"
    role="timer"
    aria-label="{{ __('site.countdown.ends_in') }}"
    :data-level="level"
    {{ $attributes->class(['cd-box']) }}
>
        <div @class(['flex flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-2xl bg-surface-muted ring-1 ring-line ring-inset', 'px-4 py-3' => ! $compact, 'flex-col !items-stretch gap-y-1.5 px-2.5 py-2' => $compact])>
            <p @class(['flex items-center gap-2 font-bold', 'text-sm' => ! $compact, 'text-[0.7rem]' => $compact]) :class="level === 'calm' ? 'text-ink' : 'text-accent-ink'">
                <span class="cd-dot" aria-hidden="true"></span>
                <span>{{ __('site.countdown.ends_in') }}</span>
                <span x-show="level !== 'calm'" x-cloak class="rounded-full bg-accent-soft px-2 py-0.5 text-xs" x-text="@js(__('site.countdown.hurry'))"></span>
            </p>
            <div @class(['flex items-start', 'gap-1.5' => ! $compact, 'justify-between gap-1' => $compact])>
                @foreach ($units as $index => [$unit, $label, $flips])
                    @if ($index > 0)<span class="mt-1.5 text-sm font-bold text-ink-subtle" aria-hidden="true">:</span>@endif
                    <div @class(['flex flex-col items-center gap-0.5', 'w-9 sm:w-10' => ! $compact, 'w-7 flex-1 max-w-9' => $compact])>
                        <div
                            class="cd-flip {{ $unit === 'seconds' ? 'cd-pulse' : '' }}"
                            x-data="{ shown: 0, old: 0, flipping: false,
                                init() {
                                    this.shown = this.old = {{ $unit }};
                                    this.$watch('{{ $unit }}', (value) => {
                                        @if ($flips)
                                            this.old = this.shown; this.shown = value; this.flipping = true;
                                            setTimeout(() => { this.flipping = false; this.old = value; }, 600);
                                        @else
                                            this.shown = this.old = value;
                                        @endif
                                    });
                                } }"
                        >
                            <div class="t"><span x-text="n(shown)"></span></div>
                            <div class="b"><span x-text="n(flipping ? old : shown)"></span></div>
                            @if ($flips)
                                <template x-if="flipping"><div class="ft"><span x-text="n(old)"></span></div></template>
                                <template x-if="flipping"><div class="fb"><span x-text="n(shown)"></span></div></template>
                            @endif
                        </div>
                        <span class="text-[0.6rem] font-semibold text-ink-muted">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </div>
</div>
