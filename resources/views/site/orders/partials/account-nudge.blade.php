@use('App\Support\Localization')
@use('App\Support\PhoneNumber')

{{--
    For an order placed without an account: open one (or log in) with the
    same phone, and every order on that number shows up in it.
    Needs $order and $phoneHasAccount.
--}}
@if ($order->user_id === null && ! $customer)
    @php($phone = PhoneNumber::forDisplay($order->phone))

    <div class="mt-5 rounded-2xl bg-brand-soft p-5 text-left">
        <p class="flex items-center gap-2 font-bold text-ink"><x-icon name="user" class="size-5 text-brand" /> {{ __('site.track.register_title') }}</p>
        @if ($phoneHasAccount)
            <p class="mt-2 text-sm text-ink-muted">{{ __('site.track.login_body', ['phone' => Localization::digits($phone)]) }}</p>
            <x-button :href="Localization::route('account.login')" variant="brand" size="sm" class="mt-4">{{ __('site.track.login_cta') }} <x-icon name="arrow-right" class="size-4" /></x-button>
        @else
            <p class="mt-2 text-sm text-ink-muted">{{ __('site.track.register_body', ['phone' => Localization::digits($phone)]) }}</p>
            <x-button :href="Localization::route('account.register', ['phone' => $phone])" variant="brand" size="sm" class="mt-4">{{ __('site.track.register_cta') }} <x-icon name="arrow-right" class="size-4" /></x-button>
        @endif
    </div>
@endif
