@use('App\Support\Localization')
@use('App\Support\PhoneNumber')

@php
    $contact = $siteContact;
    $legal = $siteLegal;

    $page = fn (string $slug): string => Localization::route('pages.show', ['page' => $slug]);

    $sellsCourses = $siteFeatures->enabled('courses');
    $sellsBooks = $siteFeatures->enabled('books');

    // Policy and about pages are created and edited in the admin panel (Content → Pages).
    // Links to switched-off website parts are left out (admin → Settings → Website sections).
    $columns = [
        __('site.footer.explore') => array_filter([
            __('site.nav.books') => $sellsBooks ? Localization::route('books.index') : null,
            __('site.nav.olympiad') => Localization::route('olympiad.index'),
            __('site.nav.programs') => $sellsCourses ? Localization::route('programs.index') : null,
            __('site.nav.courses') => $sellsCourses ? Localization::route('courses.index') : null,
            __('site.nav.learn') => $siteFeatures->enabled('videos') ? Localization::route('learn.index') : null,
            __('site.nav.arena') => $siteFeatures->enabled('arena') ? Localization::route('arena.index') : null,
            __('site.cta.free_assessment') => $sellsCourses ? Localization::route('start', ['assessment' => 1]) : null,
            __('site.nav.track_order') => $sellsBooks ? Localization::route('orders.track') : null,
        ]),
        __('site.footer.company') => array_filter([
            __('site.nav.about') => $page('about'),
            __('site.nav.teachers') => $sellsCourses ? Localization::route('teachers.index') : null,
            __('site.nav.contact') => $page('contact'),
        ]),
        __('site.footer.policies') => [
            __('site.footer.refund_policy') => $page('refund-policy'),
            __('site.footer.privacy_policy') => $page('privacy-policy'),
            __('site.footer.terms') => $page('terms'),
            __('site.footer.delivery_policy') => $page('delivery-policy'),
        ],
    ];

    $whatsappUrl = PhoneNumber::whatsappUrl($contact['whatsapp'], __('site.cta.whatsapp_message'));
@endphp

<footer class="mt-16 border-t border-line bg-surface">
    <div class="container-page grid grid-cols-2 gap-x-6 gap-y-6 py-8 sm:gap-x-8 md:grid-cols-3 lg:gap-10 lg:py-12 lg:grid-cols-[1.4fr_repeat(3,1fr)_1.2fr]">
        <div class="col-span-2 max-w-sm md:col-span-3 lg:col-span-1">
            <x-logo class="h-11 w-auto" />
            <p class="mt-4 text-sm leading-relaxed text-ink-muted">{{ $sellsCourses || ! $sellsBooks ? __('site.footer.about') : __('site.footer.about_books') }}</p>

            @php($socialLinks = array_filter(['facebook' => $contact['facebook_url'], 'youtube' => $contact['youtube_url'], 'instagram' => $contact['instagram_url']]))
            @if ($socialLinks !== [])
                <div class="mt-5 flex gap-2">
                    @foreach ($socialLinks as $network => $url)
                        <a href="{{ $url }}" rel="noopener" target="_blank" class="grid size-11 place-items-center rounded-full bg-surface-muted text-ink-muted hover:text-ink">
                            <x-icon :name="$network" class="size-5" />
                            <span class="sr-only">{{ ucfirst($network) }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Phones: Explore on the left, Company + Policies stacked on the right so both columns are about as tall. --}}
        @foreach ($columns as $heading => $links)
            @if ($loop->first)
            <nav aria-label="{{ $heading }}">
                <h2 class="text-sm font-semibold text-ink">{{ $heading }}</h2>
                <ul class="mt-3 grid gap-2 text-sm">
                    @foreach ($links as $label => $url)
                        <li><a href="{{ $url }}" class="text-ink-muted hover:text-ink">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>
            @endif
        @endforeach
        <div class="grid content-start gap-6 md:contents">
            @foreach (array_slice($columns, 1, null, true) as $heading => $links)
                <nav aria-label="{{ $heading }}">
                    <h2 class="text-sm font-semibold text-ink">{{ $heading }}</h2>
                    <ul class="mt-3 grid gap-2 text-sm">
                        @foreach ($links as $label => $url)
                            <li><a href="{{ $url }}" class="text-ink-muted hover:text-ink">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endforeach
        </div>

        <div class="col-span-2 md:col-span-3 lg:col-span-1">
            <h2 class="text-sm font-semibold text-ink">{{ __('site.footer.contact') }}</h2>
            <ul class="mt-3 grid gap-2.5 text-sm text-ink-muted sm:grid-cols-2 lg:grid-cols-1">
                @if ($contact['hotline'])
                    <li>
                        <a href="tel:{{ PhoneNumber::forTelLink($contact['hotline']) }}" class="flex items-center gap-2 hover:text-ink">
                            <x-icon name="phone" class="size-4" /> {{ Localization::digits($contact['hotline']) }}
                        </a>
                    </li>
                @endif
                @if ($whatsappUrl)
                    <li>
                        <a href="{{ $whatsappUrl }}" rel="noopener" target="_blank" class="flex items-center gap-2 hover:text-ink">
                            <x-icon name="message" class="size-4" /> {{ __('site.cta.chat_on_whatsapp') }}
                        </a>
                    </li>
                @endif
                @if ($contact['email'])
                    <li>
                        <a href="mailto:{{ $contact['email'] }}" class="flex items-center gap-2 break-all hover:text-ink">
                            <x-icon name="mail" class="size-4 shrink-0" /> {{ $contact['email'] }}
                        </a>
                    </li>
                @endif
                @if ($contact['office_hours'])
                    <li class="flex items-center gap-2">
                        <x-icon name="clock" class="size-4" />
                        {{ __('site.footer.office_hours', ['hours' => Localization::digits($contact['office_hours'])]) }}
                    </li>
                @endif
            </ul>

            @if ($contact['address'])
                <address class="mt-2 text-sm leading-relaxed text-ink-muted not-italic">{{ $contact['address'] }}</address>
            @endif

            <h2 class="mt-4 text-sm font-semibold text-ink">{{ __('site.footer.we_accept') }}</h2>
            <p class="mt-1.5 text-sm text-ink-muted">{{ __('site.footer.payment_methods') }}</p>
        </div>
    </div>

    <div class="border-t border-line">
        <div class="container-page flex flex-col gap-2 py-5 text-xs text-ink-subtle sm:flex-row sm:items-center sm:justify-between">
            <p>{{ __('site.footer.rights', ['year' => Localization::digits(now()->year)]) }}</p>
            @if ($legal['trade_license'] || $legal['tin'])
                <p class="flex flex-wrap gap-x-4">
                    @if ($legal['trade_license'])
                        <span>{{ __('site.footer.trade_license', ['number' => $legal['trade_license']]) }}</span>
                    @endif
                    @if ($legal['tin'])
                        <span>{{ __('site.footer.tin', ['number' => $legal['tin']]) }}</span>
                    @endif
                </p>
            @endif
        </div>
    </div>
</footer>
