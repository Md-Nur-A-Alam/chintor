@use('App\Support\Localization')

<x-layouts.app :title="__('account.register.title')" :noindex="true">
    <x-site.auth-card :title="__('account.register.title')" :subtitle="__('account.register.subtitle')">
        <form method="POST" action="{{ Localization::route('account.register.store') }}" class="grid gap-4">
            @csrf

            <x-form.field name="name" :label="__('account.fields.name')" autocomplete="name" required autofocus />
            <x-form.field name="phone" type="tel" :label="__('account.fields.phone')" :value="request()->string('phone')->limit(20, '')->toString() ?: null" inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX" required />
            <x-form.password name="password" :label="__('account.fields.password')" :help="__('account.register.password_help')" autocomplete="new-password" minlength="8" />

            {{-- Honeypot --}}
            <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

            <x-button type="submit" size="lg" class="mt-2 w-full">{{ __('account.register.submit') }} <x-icon name="arrow-right" class="size-5" /></x-button>
        </form>

        <ul class="mt-6 grid gap-2 border-t border-line pt-5 text-sm text-ink-muted">
            @foreach (__('account.register.benefits') as $benefit)
                <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 size-4 text-brand" /> {{ $benefit }}</li>
            @endforeach
        </ul>

        <x-slot:footer>
            {{ __('account.register.have_account') }}
            <a href="{{ Localization::route('account.login') }}" class="font-semibold text-accent-ink hover:underline">{{ __('account.register.login_instead') }}</a>
        </x-slot:footer>
    </x-site.auth-card>
</x-layouts.app>
