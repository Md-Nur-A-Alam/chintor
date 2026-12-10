@use('App\Support\Localization')

{{--
    "Where is my order?" strip: order number + phone opens the tracking
    page, no login needed. Used on the homepage and the books page.
--}}
@props([
    'title' => null,
    'subtitle' => null,
])

<div {{ $attributes->class(['relative isolate overflow-hidden rounded-[2rem] bg-surface p-6 shadow-card ring-1 ring-line sm:p-8']) }}>
    <div aria-hidden="true" class="absolute -top-16 -left-16 -z-10 size-48 rounded-full bg-brand-soft blur-2xl"></div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_1.5fr] lg:items-center">
        <div class="flex items-start gap-4">
            <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-soft text-brand">
                <x-icon name="truck" class="size-6" />
            </span>
            <div>
                <h2 class="text-2xl font-bold text-ink">{{ $title ?? __('site.track.card_title') }}</h2>
                <p class="mt-1 text-ink-muted">{{ $subtitle ?? __('site.track.card_subtitle') }}</p>
            </div>
        </div>

        <form method="GET" action="{{ Localization::route('orders.track') }}" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <x-form.field name="reference" :label="__('site.track.reference')" placeholder="CH-O-2611-0001" autocomplete="off" required />
            <x-form.field name="phone" type="tel" :label="__('site.track.phone')" placeholder="01XXXXXXXXX" inputmode="tel" autocomplete="tel" required />
            <x-button type="submit" variant="brand" class="h-11">{{ __('site.track.submit') }} <x-icon name="arrow-right" class="size-4" /></x-button>
        </form>
    </div>
</div>
