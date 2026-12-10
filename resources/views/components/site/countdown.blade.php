@props([
    'endsAt',
    'compact' => false,
])

{{--
    Live "time left" for a limited-time discount. It counts down against the
    server's clock (the offset is measured on page load), so changing the
    phone's clock does not extend the offer. When it reaches zero the page
    reloads once, and the regular price shows.
--}}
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
        n(value) { return value.toLocaleString(this.locale, { minimumIntegerDigits: 2, useGrouping: false }); },
        get days() { return Math.floor(this.left / 86400); },
        get hours() { return Math.floor((this.left % 86400) / 3600); },
        get minutes() { return Math.floor((this.left % 3600) / 60); },
        get seconds() { return this.left % 60; },
        get urgent() { return this.left < 86400; },
    }"
    role="timer"
    aria-label="{{ __('site.countdown.ends_in') }}"
    {{ $attributes->class(['rounded-2xl px-3 py-2 ring-1 ring-inset']) }}
    :class="urgent ? 'bg-accent-soft text-accent-ink ring-accent-ink/30' : 'bg-surface-muted text-ink ring-line'"
>
    <p @class(['font-semibold', 'text-xs' => $compact, 'text-sm' => ! $compact])>{{ __('site.countdown.ends_in') }}</p>
    <div @class(['mt-1 flex items-end gap-2 font-bold tabular-nums', 'text-base' => $compact, 'text-2xl' => ! $compact])>
        <template x-for="part in [[days, @js(__('site.countdown.days'))], [hours, @js(__('site.countdown.hours'))], [minutes, @js(__('site.countdown.minutes'))], [seconds, @js(__('site.countdown.seconds'))]]" :key="part[1]">
            <span class="flex flex-col items-center leading-none">
                <span x-text="n(part[0])"></span>
                <span class="mt-1 text-[0.65rem] font-medium opacity-75" x-text="part[1]"></span>
            </span>
        </template>
    </div>
</div>
