@use('App\Support\PhoneNumber')
@use('App\Enums\BookFormat')
@use('App\Http\Requests\Site\StoreOrderRequest')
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
                couponCode: @js(old('coupon_code', '')),
                couponDiscount: 0,
                couponMessage: '',
                couponOk: false,
                couponBusy: false,
                async applyCoupon() {
                    if (this.couponCode.trim() === '') { this.couponDiscount = 0; this.couponMessage = ''; this.couponOk = false; return; }
                    this.couponBusy = true;
                    try {
                        const response = await fetch(@js(Localization::route('orders.coupon', ['book' => $book])), {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? @js(csrf_token()) },
                            body: JSON.stringify({ code: this.couponCode, format: @js($format->value), quantity: this.copies, phone: document.getElementById('field-phone')?.value ?? '' }),
                        });
                        const data = await response.json();
                        this.couponOk = data.valid === true;
                        this.couponDiscount = this.couponOk ? data.discount : 0;
                        this.couponMessage = data.message ?? @js(__('site.coupon.invalid'));
                    } catch (error) {
                        this.couponOk = false; this.couponDiscount = 0; this.couponMessage = @js(__('site.coupon.try_again'));
                    }
                    this.couponBusy = false;
                },
                get total() { return Math.max(0, this.unitPrice * this.copies - this.couponDiscount) + (this.delivery ?? 0); },
                taka(amount) { return '৳' + Number(amount).toLocaleString(@js(app()->getLocale() === 'bn' ? 'bn-BD' : 'en-IN')) },
            }"
            x-init="$watch('quantity', () => { if (couponCode.trim() !== '') { applyCoupon(); } })"
            class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-[1fr_22rem] lg:items-start"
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
                            <x-form.location :district="$customer?->district" :upazila="$customer?->upazila" :district-label="__('site.checkout.district')" :upazila-label="__('site.checkout.upazila')" required @district-changed="district = $event.detail" />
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
                    <x-site.payment-accounts :accounts="$paymentAccounts" required />
                    <div class="mt-4 grid gap-4 md:grid-cols-2">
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
                            @if ($endsAt = $book->discountEndsAt($format))
                                <x-site.countdown :ends-at="$endsAt" compact class="mt-2" />
                            @endif
                        </div>
                    </div>

                    @if ($ships)
                        <div class="mt-4">
                            <x-form.field name="quantity" type="number" :label="__('site.checkout.quantity')" min="1" :max="$maxQuantity" x-model.number="quantity" :value="1" required />
                        </div>
                    @endif

                    <div class="mt-4 grid gap-1.5">
                        <label for="field-coupon_code" class="text-sm font-medium text-ink">{{ __('site.coupon.label') }}</label>
                        <div class="flex gap-2">
                            <input id="field-coupon_code" name="coupon_code" type="text" x-model="couponCode" @keydown.enter.prevent="applyCoupon()" autocomplete="off" autocapitalize="characters" maxlength="40" class="h-11 min-w-0 flex-1 rounded-xl bg-surface px-3.5 uppercase text-ink ring-1 ring-line-strong outline-none ring-inset focus:ring-2 focus:ring-focus">
                            <button type="button" @click="applyCoupon()" :disabled="couponBusy" class="h-11 shrink-0 rounded-xl bg-surface-muted px-4 text-sm font-semibold text-ink ring-1 ring-line hover:bg-surface-raised">{{ __('site.coupon.apply') }}</button>
                        </div>
                        <p x-show="couponMessage" x-text="couponMessage" :class="couponOk ? 'text-brand' : 'text-accent-ink'" class="text-sm font-medium"></p>
                        @error('coupon_code')<p class="text-sm font-medium text-accent-ink">{{ $message }}</p>@enderror
                    </div>

                    <dl class="mt-4 grid gap-2 border-t border-line pt-4 text-sm">
                        <div class="flex justify-between"><dt class="text-ink-muted">{{ __('site.checkout.subtotal') }}</dt><dd class="font-medium text-ink" x-text="taka(unitPrice * copies)">৳{{ Localization::digits($book->priceFor($format)) }}</dd></div>
                        <div class="flex justify-between" x-show="couponDiscount > 0" x-cloak><dt class="text-ink-muted">{{ __('site.coupon.discount_line') }}</dt><dd class="font-medium text-brand" x-text="'−' + taka(couponDiscount)"></dd></div>
                        @if ($ships)
                            <div class="flex justify-between gap-3">
                                <dt class="text-ink-muted">{{ __('site.checkout.delivery') }}</dt>
                                <dd class="text-right font-medium text-ink" x-text="delivery === null ? @js(__('site.checkout.delivery_by_district')) : taka(delivery)"></dd>
                            </div>
                        @endif
                        <div class="flex items-baseline justify-between border-t border-line pt-3">
                            <dt class="text-ink-muted">{{ __('site.checkout.total') }}</dt>
                            <dd class="text-2xl font-bold text-accent-ink" x-text="taka(total)">৳{{ Localization::digits($book->priceFor($format)) }}</dd>
                        </div>
                    </dl>

                    <x-button type="submit" size="lg" class="mt-5 w-full">{{ __('site.checkout.submit_order') }}</x-button>
                </x-card>
            </aside>
        </form>
    </div>
</x-layouts.app>
