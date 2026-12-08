@use('App\Support\Localization')
@use('Illuminate\Support\Facades\Storage')

{{--
    E-books bought with this order: read / download buttons for the
    account that holds the order once the payment is verified; anyone else
    is asked to sign in to that account.
    Expects $order with items.book.bundleItems loaded.
--}}
@php
    $ebooks = $order->ebookBooks();
    // E-books open only inside the account that holds the order.
    $isOwner = $customer !== null && $order->user_id === $customer->id;
@endphp

@if ($ebooks->isNotEmpty())
    <div class="mt-5 rounded-2xl bg-brand-soft p-5 text-left">
        <p class="flex items-center gap-2 font-bold text-ink"><x-icon name="monitor" class="size-5 text-brand" /> {{ __('site.book.your_ebooks') }}</p>

        @if (! $isOwner)
            <p class="mt-2 text-sm text-ink-muted">{{ __('account.checkout.ebook_in_account') }}</p>
            @unless ($customer)
                <x-button :href="Localization::route('account.login')" size="sm" class="mt-3">{{ __('account.nav.login') }} <x-icon name="arrow-right" class="size-4" /></x-button>
            @endunless
        @elseif ($order->ebooksAreUnlocked())
            <ul class="mt-4 grid gap-3">
                @foreach ($ebooks as $ebook)
                    <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-surface p-3 ring-1 ring-line">
                        <span class="font-semibold text-ink">{{ $ebook->translate('title') }}@if ($ebook->translate('subtitle')) <span class="block text-xs font-normal text-ink-muted">{{ $ebook->translate('subtitle') }}</span>@endif</span>
                        <span class="flex gap-2">
                            @if ($ebook->ebook_reader_path && Storage::disk('local')->exists($ebook->ebook_reader_path))
                                <x-button :href="Localization::route('ebooks.read', ['order' => $order->ulid, 'book' => $ebook])" size="sm" target="_blank" rel="noopener">{{ __('site.book.read_online') }}</x-button>
                            @endif
                            @if ($ebook->ebook_pdf_path && Storage::disk('local')->exists($ebook->ebook_pdf_path))
                                <x-button :href="Localization::route('ebooks.download', ['order' => $order->ulid, 'book' => $ebook])" size="sm" variant="secondary">PDF</x-button>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-3 text-xs text-ink-muted">{{ __('site.book.ebook_link_private') }}</p>
        @else
            <p class="mt-2 text-sm text-ink-muted">{{ __('site.book.ebook_pending') }}</p>
        @endif
    </div>
@endif
