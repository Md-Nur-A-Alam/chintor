@use('App\Support\PhoneNumber')
@use('App\Enums\BookFormat')
@use('App\Enums\PaymentMethod')
@use('App\Http\Requests\Site\StoreOrderRequest')
@use('App\Support\Districts')
@use('App\Support\Localization')

{{--
    Checkout for one book in one format. A printed copy asks for the
    address and quantity and adds the courier charge; an e-book asks only
    for name, phone and payment, and opens after the payment is verified.
--}}
@php
    $ships = $format->needsShipping();
    $prices = $book->pricesFor($format);

    // District → delivery charge, for the live total (the server recalculates on submit).
    $defaultZone = $deliveryZones->firstWhere('is_default', true) ?? $deliveryZones->first();
    $chargeByDistrict = [];
    foreach ($deliveryZones as $zone) {
        foreach ($zone->districts ?? [] as $district) {
            $chargeByDistrict[$district] = $zone->charge;
        }
    }
    $maxQuantity = min(StoreOrderRequest::MAX_QUANTITY, max(1, $book->availableStock()));
@endphp

<x-layouts.app :title="__('site.checkout.order_title')" :noindex="true">
    <div class="container-page py-10">
        <a href="{{ Localization::route('books.show', ['book' => $book]) }}" class="text-sm font-medium text-accent-ink hover:underline">← {{ $book->translate('title') }}</a>
        <h1 class="mt-3 text-3xl font-bold text-ink sm:text-4xl">{{ __('site.checkout.order_title') }}</h1>
        <p class="mt-1 text-sm text-ink-subtle">{{ __('site.required_hint') }}</p>

        {{-- Format switch (links, so it works without JavaScript) --}}
        @if (count($formats) > 1)
            <nav aria-label="{{ __('site.book.choose_format') }}" class="mt-6 inline-flex rounded-full bg-surface-muted p-1 ring-1 ring-line">
                @foreach ($formats as $option)
                    <a
                        href="{{ Localization::route('orders.create', ['book' => $book, 'format' => $option->value]) }}"
                        @if ($option === $format) aria-current="page" @endif
                        @class([
                            'inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-sm font-semibold transition',
                            'bg-surface-raised text-ink shadow-card' => $option === $format,
                            'text-ink-muted hover:text-ink' => $option !== $format,
                        ])
                    >
                        <x-icon :name="$option === BookFormat::Ebook ? 'monitor' : 'truck'" class="size-4" />
                        {{ __("site.book.formats.{$option->value}") }}
                    </a>
                @endforeach
            </nav>
        @endif

        <form
            method="POST"
            action="{{ Localization::route('orders.store', ['book' => $book]) }}"
            x-data="{
                unitPrice: {{ $book->priceFor($format) }},
                ships: @js($ships),
                quantity: {{ (int) old('quantity', 1) }},
                district: @js(old('district', $customer?->district ?? '')),
                charges: @js($chargeByDistrict),
                defaultCharge: {{ $defaultZone?->charge ?? 0 }},
                get delivery() { return ! this.ships ? 0 : (this.district === '' ? null : (this.charges[this.district] ?? this.defaultCharge)) },
                get copies() { return this.ships ? this.quantity : 1 },
                taka(amount) { return '৳' + Number(amount).toLocaleString(@js(app()->getLocale() === 'bn' ? 'bn-BD' : 'en-IN')) },
            }"
            class="mt-8 grid gap-8 lg:grid-cols-[1fr_22rem] lg:items-start"
        >
            @csrf
            <input type="hidden" name="format" value="{{ $format->value }}">
            <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

            <div class="grid gap-6">
                {{-- Signed-in customers get their profile filled in; guests are invited to log in. --}}
                @if ($customer)
                    <p class="flex items-center gap-2 rounded-2xl bg-brand-soft px-4 py-3 text-sm font-medium text-brand">
                        <x-icon name="user" class="size-4 shrink-0" /> {{ __('account.checkout.saved_to_account') }}
                    </p>
                @else
                    <p class="flex flex-wrap items-center gap-x-3 gap-y-2 rounded-2xl bg-surface-muted px-4 py-3 text-sm text-ink-muted">
                        <span class="flex-1">{{ __('account.checkout.login_hint') }}</span>
                        <a href="{{ Localization::route('account.login') }}" class="font-semibold text-accent-ink hover:underline">{{ __('account.checkout.login') }}</a>
                        <a href="{{ Localization::route('account.register') }}" class="font-semibold text-accent-ink hover:underline">{{ __('account.checkout.register') }}</a>
                    </p>
                @endif

                <x-card :title="__('site.lead.step_details')">
                    <div class="grid gap-4 md:grid-cols-2">
                        <x-form.field name="customer_name" :label="__('site.checkout.customer_name')" :value="$customer?->name" autocomplete="name" required />
                        <x-form.field name="phone" type="tel" :label="__('site.checkout.phone')" :value="PhoneNumber::forDisplay($customer?->phone)" inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX" required />
                        @if ($ships)
                            <x-form.field name="alt_phone" type="tel" :label="__('site.checkout.alt_phone')" :value="PhoneNumber::forDisplay($customer?->alt_phone)" inputmode="tel" />
                            <x-form.select name="district" :label="__('site.checkout.district')" :options="Districts::options()" :value="$customer?->district" placeholder="—" x-model="district" required />
                            <x-form.field name="upazila" :label="__('site.checkout.upazila')" :value="$customer?->upazila" />
                            <div class="md:col-span-2">
                                <x-form.textarea name="shipping_address" :label="__('site.checkout.address')" :value="$customer?->address" rows="2" autocomplete="street-address" required />
                            </div>
                        @endif
                        <div class="md:col-span-2">
                            <x-form.field name="notes" :label="__('site.checkout.notes')" />
                        </div>
                    </div>

                    @unless ($ships)
                        <p class="mt-4 flex items-start gap-2 rounded-2xl bg-brand-soft p-4 text-sm text-ink">
                            <x-icon name="monitor" class="mt-0.5 size-4 shrink-0 text-brand" />
                            {{ __('site.book.ebook_delivery_note') }}
                        </p>
                    @endunless
                </x-card>

                <x-card :title="__('site.checkout.payment')" :description="__('site.checkout.payment_steps')">
                    <x-site.payment-accounts :accounts="$paymentAccounts" />
                    <div class="mt-4 grid gap-4 md:grid-cols-3">
                        <x-form.select name="payment_method" :label="__('site.checkout.payment_method')" :options="PaymentMethod::options()" placeholder="—" required />
                        <x-form.field name="sender_number" type="tel" :label="__('site.checkout.sender_number')" placeholder="01XXXXXXXXX" required />
                        <x-form.field name="transaction_id" :label="__('site.checkout.transaction_id')" autocomplete="off" required />
                    </div>
                </x-card>
            </div>

            <aside class="lg:sticky lg:top-28">
                <x-card :title="__('site.checkout.summary')">
                    <div class="flex gap-4">
                        @if ($book->cover_url)
                            <img src="{{ $book->cover_url }}" alt="" class="h-24 w-18 rounded-lg object-cover ring-1 ring-line">
                        @endif
                        <div>
                            <p class="font-semibold text-ink">{{ $book->translate('title') }}</p>
                            <p class="mt-0.5 text-xs font-semibold text-accent-ink">{{ __("site.book.formats.{$format->value}") }}</p>
                            <x-price :regular="$prices['regular']" :discounted="$prices['discounted']" size="sm" class="mt-1" />
                        </div>
                    </div>

                    @if ($ships)
                        <div class="mt-4">
                            <x-form.field name="quantity" type="number" :label="__('site.checkout.quantity')" min="1" :max="$maxQuantity" x-model.number="quantity" :value="1" required />
                        </div>
                    @endif

                    <dl class="mt-4 grid gap-2 border-t border-line pt-4 text-sm">
                        <div class="flex justify-between"><dt class="text-ink-muted">{{ __('site.checkout.subtotal') }}</dt><dd class="font-medium text-ink" x-text="taka(unitPrice * copies)">৳{{ Localization::digits($book->priceFor($format)) }}</dd></div>
                        @if ($ships)
                            <div class="flex justify-between gap-3">
                                <dt class="text-ink-muted">{{ __('site.checkout.delivery') }}</dt>
                                <dd class="text-right font-medium text-ink" x-text="delivery === null ? @js(__('site.checkout.delivery_by_district')) : taka(delivery)"></dd>
                            </div>
                        @endif
                        <div class="flex items-baseline justify-between border-t border-line pt-3">
                            <dt class="text-ink-muted">{{ __('site.checkout.total') }}</dt>
                            <dd class="text-2xl font-bold text-accent-ink" x-text="taka(unitPrice * copies + (delivery ?? 0))">৳{{ Localization::digits($book->priceFor($format)) }}</dd>
                        </div>
                    </dl>

                    <x-button type="submit" size="lg" class="mt-5 w-full">{{ __('site.checkout.submit_order') }}</x-button>
                </x-card>
            </aside>
        </form>
    </div>
</x-layouts.app>
