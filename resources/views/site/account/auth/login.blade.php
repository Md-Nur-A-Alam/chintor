@use('App\Support\Localization')

<x-layouts.app :title="__('account.login.title')" :noindex="true">
    <x-site.auth-card :title="__('account.login.title')" :subtitle="__('account.login.subtitle')">
        @include('site.account.partials.google-button')

        <form method="POST" action="{{ Localization::route('account.login.store') }}" class="grid gap-4">
            @csrf

            @error('login')
                <p role="alert" class="rounded-xl bg-accent-soft px-4 py-3 text-sm font-medium text-accent-ink">{{ $message }}</p>
            @enderror

            <div class="grid gap-1.5">
                <label for="field-login" class="text-sm font-medium text-ink">{{ __('account.fields.login') }}</label>
                <input
                    id="field-login"
                    type="text"
                    name="login"
                    value="{{ old('login') }}"
                    autocomplete="username"
                    placeholder="{{ __('account.login.placeholder') }}"
                    required
                    autofocus
                    class="h-12 rounded-xl bg-surface px-4 text-ink ring-1 ring-line-strong outline-none ring-inset placeholder:text-ink-subtle focus:ring-2 focus:ring-focus"
                >
            </div>

            <x-form.password name="password" :label="__('account.fields.password')" autocomplete="current-password" />

            <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                <label class="inline-flex cursor-pointer items-center gap-2 text-ink-muted">
                    <input type="checkbox" name="remember" value="1" checked class="size-4 accent-[var(--accent)]">
                    {{ __('account.login.remember') }}
                </label>
                <a href="{{ Localization::route('account.password.request') }}" class="font-semibold text-accent-ink hover:underline">{{ __('account.login.forgot') }}</a>
            </div>

            <x-button type="submit" size="lg" class="mt-2 w-full">{{ __('account.login.submit') }} <x-icon name="arrow-right" class="size-5" /></x-button>
        </form>

        <x-slot:footer>
            {{ __('account.login.no_account') }}
            <a href="{{ Localization::route('account.register') }}" class="font-semibold text-accent-ink hover:underline">{{ __('account.login.create_one') }}</a>
        </x-slot:footer>
    </x-site.auth-card>
</x-layouts.app>
