@use('App\Support\Localization')
@use('App\Support\PhoneNumber')

<x-layouts.app :title="__('account.password_reset.title')" :noindex="true">
    <x-site.auth-card :title="__('account.password_reset.title')" :subtitle="__('account.password_reset.subtitle')">
        <form method="POST" action="{{ Localization::route('account.password.email') }}" class="grid gap-4">
            @csrf
            <x-form.field name="email" type="email" :label="__('account.fields.email')" autocomplete="email" placeholder="you@example.com" required autofocus />
            <x-button type="submit" size="lg" class="w-full">{{ __('account.password_reset.submit') }}</x-button>
        </form>

        <p class="mt-6 rounded-xl bg-surface-muted px-4 py-3 text-sm text-ink-muted">
            {{ __('account.password_reset.no_email') }}
            @if ($siteContact['hotline'])
                <a href="tel:{{ PhoneNumber::forTelLink($siteContact['hotline']) }}" class="font-semibold text-accent-ink hover:underline">{{ Localization::digits($siteContact['hotline']) }}</a>
            @endif
        </p>

        <x-slot:footer>
            <a href="{{ Localization::route('account.login') }}" class="font-semibold text-accent-ink hover:underline">{{ __('account.password_reset.back') }}</a>
        </x-slot:footer>
    </x-site.auth-card>
</x-layouts.app>
