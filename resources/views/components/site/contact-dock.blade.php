@use('App\Support\Localization')
@use('App\Support\PhoneNumber')

@php
    $contact = $siteContact;
    $telNumber = PhoneNumber::forTelLink($contact['hotline']);
    $chat = $chatButton;
    $chatNumber = $chat['number'] ?: $contact['whatsapp'];
    $chatMessage = $chat['message_'.app()->getLocale()] ?: __('site.cta.whatsapp_message');
    $routeBook = request()->route('book');

    if ($chat['book_message'] && $routeBook instanceof \App\Models\Book) {
        $chatMessage = __('site.cta.whatsapp_book_message', ['title' => $routeBook->translate('title')]);
    }

    $whatsappUrl = PhoneNumber::whatsappUrl($chatNumber, $chatMessage);
    $chatVisible = $chat['enabled'] && $whatsappUrl;
    $px = ['sm' => 48, 'md' => 56, 'lg' => 68][$chat['size']] ?? 56;
    $radius = ['circle' => '9999px', 'square' => '4px', 'rounded' => '18px'][$chat['shape']] ?? '9999px';
    $side = $chat['side'] === 'left' ? 'left' : 'right';
    $showOnMobile = in_array($chat['devices'], ['all', 'mobile'], true);
    $showOnDesktop = in_array($chat['devices'], ['all', 'desktop'], true);
    $primaryCta = $siteFeatures->enabled('courses')
        ? ['label' => __('site.cta.start_learning'), 'url' => Localization::route('start')]
        : ($siteFeatures->enabled('books')
            ? ['label' => __('site.cta.buy_books'), 'url' => Localization::route('books.index')]
            : ['label' => __('site.nav.olympiad'), 'url' => Localization::route('olympiad.index')]);
@endphp

{{-- Mobile: always-visible action bar (call · WhatsApp · primary CTA). --}}
<div class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-surface/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden">
    <div class="flex items-center gap-2 px-3 py-2.5">
        @if ($telNumber)
            <a href="tel:{{ $telNumber }}" class="grid size-12 shrink-0 place-items-center rounded-full bg-brand-soft text-brand">
                <x-icon name="phone" class="size-5" />
                <span class="sr-only">{{ __('site.cta.call') }}</span>
            </a>
        @endif
        @if ($whatsappUrl && ! ($chatVisible && $showOnMobile))
            <a href="{{ $whatsappUrl }}" rel="noopener" target="_blank" class="grid size-12 shrink-0 place-items-center rounded-full bg-[#25D366] text-white">
                <x-icon name="message" class="size-5" />
                <span class="sr-only">{{ __('site.cta.chat_on_whatsapp') }}</span>
            </a>
        @endif
        <x-button :href="$primaryCta['url']" size="lg" class="flex-1">
            {{ $primaryCta['label'] }}
        </x-button>
    </div>
</div>

{{-- Floating chat button (admin → Settings → Chat button). Sits above the mobile bar on phones. --}}
@if ($chatVisible)
    <style>
        .chat-fab { position: fixed; z-index: 40; bottom: 5.5rem; {{ $side }}: 1rem; width: {{ $px }}px; height: {{ $px }}px; border-radius: {{ $radius }}; background: {{ $chat['color'] }}; color: #fff; display: {{ $showOnMobile ? 'grid' : 'none' }}; place-items: center; box-shadow: 0 6px 18px rgb(0 0 0 / .18); transition: transform .15s; }
        .chat-fab:hover { transform: scale(1.06); }
        .chat-fab-glow { position: absolute; inset: 0; border-radius: inherit; background: {{ $chat['color'] }}; opacity: .5; animation: chat-fab-pulse 2.2s ease-out infinite; z-index: -1; }
        @keyframes chat-fab-pulse { 0% { transform: scale(1); opacity: .5; } 100% { transform: scale(1.6); opacity: 0; } }
        @media (prefers-reduced-motion: reduce) { .chat-fab-glow { animation: none; opacity: .25; transform: scale(1.25); } }
        @media (min-width: 768px) { .chat-fab { bottom: 1.5rem; {{ $side }}: 1.5rem; display: {{ $showOnDesktop ? 'grid' : 'none' }}; } }
    </style>
    <a href="{{ $whatsappUrl }}" rel="noopener" target="_blank" class="chat-fab" aria-label="{{ __('site.cta.chat_on_whatsapp') }}">
        @if ($chat['glow'])<span class="chat-fab-glow" aria-hidden="true"></span>@endif
        @if ($chat['icon_url'])
            <img src="{{ $chat['icon_url'] }}" alt="" style="width: 60%; height: 60%; object-fit: contain;">
        @else
            <x-icon name="message" style="width: 48%; height: 48%;" />
        @endif
    </a>
@endif
