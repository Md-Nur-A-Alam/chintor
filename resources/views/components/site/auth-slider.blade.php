@props([
    'mode' => 'login',
])

@use('App\Support\Localization')

{{--
    Customer sign-in and sign-up on one card. On a laptop a coloured panel slides
    over whichever form is not in use; on a phone the two forms switch with tabs
    (no big sliding surface on small, slow devices). Errors and old input are shown
    only on the form that was actually submitted.
--}}
@php
    $isLogin = $mode === 'login';
    $loginUrl = Localization::route('account.login');
    $registerUrl = Localization::route('account.register');
    $inputClasses = 'h-12 rounded-xl bg-surface px-4 text-ink ring-1 ring-line-strong outline-none ring-inset placeholder:text-ink-subtle focus:ring-2 focus:ring-focus';
    $registerOld = fn (string $key, ?string $default = null) => ! $isLogin ? old($key, $default) : $default;
@endphp

<section class="relative overflow-hidden">
    <div aria-hidden="true" class="bg-aurora pointer-events-none absolute inset-0"></div>
    <div aria-hidden="true" class="bg-dots pointer-events-none absolute inset-0"></div>

    <div class="container-page relative py-10 lg:py-16">
        <div
            x-data="{
                mode: @js($mode),
                urls: { login: @js($loginUrl), register: @js($registerUrl) },
                go(next) {
                    this.mode = next;
                    history.replaceState(null, '', this.urls[next] + window.location.search);
                    this.$nextTick(() => this.$refs[next + 'First']?.focus({ preventScroll: true }));
                },
            }"
            class="animate-pop mx-auto w-full max-w-md md:max-w-4xl"
        >
            <div class="mb-4 grid grid-cols-2 rounded-full bg-surface-muted p-1 ring-1 ring-line md:hidden" role="tablist">
                <button type="button" role="tab" x-on:click="go('login')" x-bind:aria-selected="mode === 'login'" x-bind:class="mode === 'login' ? 'bg-brand text-brand-ink shadow-card' : 'text-ink-muted'" class="cursor-pointer rounded-full px-4 py-2.5 text-sm font-semibold transition">{{ __('account.slider.tab_login') }}</button>
                <button type="button" role="tab" x-on:click="go('register')" x-bind:aria-selected="mode === 'register'" x-bind:class="mode === 'register' ? 'bg-brand text-brand-ink shadow-card' : 'text-ink-muted'" class="cursor-pointer rounded-full px-4 py-2.5 text-sm font-semibold transition">{{ __('account.slider.tab_register') }}</button>
            </div>

            <div class="relative overflow-hidden rounded-[1.5rem] bg-surface shadow-card ring-1 ring-line md:grid md:grid-cols-2">
                {{-- Log in --}}
                <div x-bind:class="mode === 'login' ? '' : 'max-md:hidden'" x-bind:inert="mode !== 'login'" class="p-6 sm:p-8 md:p-10">
                    <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ __('account.login.title') }}</h1>
                    <p class="mt-2 text-sm text-ink-muted">{{ __('account.login.subtitle') }}</p>

                    @if (session('status'))
                        <p role="status" class="mt-5 rounded-xl bg-brand-soft px-4 py-3 text-sm font-medium text-brand">{{ session('status') }}</p>
                    @endif

                    <form method="POST" action="{{ Localization::route('account.login.store') }}" class="mt-6 grid gap-4">
                        @csrf

                        @if ($isLogin)
                            @error('phone')
                                <p role="alert" class="rounded-xl bg-accent-soft px-4 py-3 text-sm font-medium text-accent-ink">{{ $message }}</p>
                            @enderror
                        @endif

                        <div class="grid gap-1.5">
                            <label for="login-phone" class="text-sm font-medium text-ink">{{ __('account.fields.phone') }}</label>
                            <input id="login-phone" x-ref="loginFirst" type="tel" name="phone" value="{{ $isLogin ? old('phone') : '' }}" inputmode="tel" autocomplete="username" placeholder="01XXXXXXXXX" required @if ($isLogin) autofocus @endif class="{{ $inputClasses }}">
                        </div>

                        <x-form.password id="login-password" name="password" :label="__('account.fields.password')" autocomplete="current-password" :error-bag="$isLogin ? 'default' : 'none'" />

                        <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                            <label class="inline-flex cursor-pointer items-center gap-2 text-ink-muted">
                                <input type="checkbox" name="remember" value="1" checked class="size-4 accent-[var(--accent)]">
                                {{ __('account.login.remember') }}
                            </label>
                            <a href="{{ Localization::route('account.password.request') }}" class="font-semibold text-accent-ink hover:underline">{{ __('account.login.forgot') }}</a>
                        </div>

                        <x-button type="submit" size="lg" class="mt-1 w-full">{{ __('account.login.submit') }} <x-icon name="arrow-right" class="size-5" /></x-button>
                    </form>
                </div>

                {{-- Sign up --}}
                <div x-bind:class="mode === 'register' ? '' : 'max-md:hidden'" x-bind:inert="mode !== 'register'" class="p-6 sm:p-8 md:p-10" @if ($isLogin) x-cloak @endif>
                    <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ __('account.register.title') }}</h1>
                    <p class="mt-2 text-sm text-ink-muted">{{ __('account.register.subtitle') }}</p>

                    <form method="POST" action="{{ Localization::route('account.register.store') }}" class="mt-6 grid gap-4">
                        @csrf

                        <div class="grid gap-1.5">
                            <label for="register-name" class="text-sm font-medium text-ink">{{ __('account.fields.name') }}</label>
                            <input id="register-name" x-ref="registerFirst" type="text" name="name" value="{{ $registerOld('name') }}" autocomplete="name" required @if (! $isLogin) autofocus @endif class="{{ $inputClasses }}">
                            @if (! $isLogin) @error('name')<p class="text-sm text-accent-ink">{{ $message }}</p>@enderror @endif
                        </div>

                        <div class="grid gap-1.5">
                            <label for="register-phone" class="text-sm font-medium text-ink">{{ __('account.fields.phone') }}</label>
                            <input id="register-phone" type="tel" name="phone" value="{{ $registerOld('phone', request()->string('phone')->limit(20, '')->toString() ?: null) }}" inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX" required class="{{ $inputClasses }}">
                            @if (! $isLogin) @error('phone')<p class="text-sm text-accent-ink">{{ $message }}</p>@enderror @endif
                        </div>

                        <x-form.password id="register-password" name="password" :label="__('account.fields.password')" :help="__('account.register.password_help')" autocomplete="new-password" minlength="8" :error-bag="$isLogin ? 'none' : 'default'" />

                        {{-- Honeypot --}}
                        <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

                        <x-button type="submit" size="lg" class="mt-1 w-full">{{ __('account.register.submit') }} <x-icon name="arrow-right" class="size-5" /></x-button>
                    </form>
                </div>

                {{-- Sliding panel (laptop and larger) --}}
                <div
                    aria-hidden="true"
                    x-bind:class="mode === 'login' ? 'translate-x-full' : 'translate-x-0'"
                    class="pointer-events-none absolute inset-y-0 left-0 hidden w-1/2 overflow-hidden bg-gradient-to-br from-teal-600 via-teal-800 to-teal-950 text-white transition-transform duration-700 ease-[cubic-bezier(0.65,0,0.35,1)] motion-reduce:transition-none md:block"
                >
                    <div class="bg-dots absolute inset-0 opacity-30"></div>
                    <div class="absolute -top-20 -right-20 size-72 rounded-full bg-coral-500/30 blur-3xl"></div>
                    <div class="absolute -bottom-24 -left-10 size-72 rounded-full bg-sun-400/20 blur-3xl"></div>
                    <span class="animate-float absolute top-[12%] left-[14%] text-6xl font-bold text-white/10">∑</span>
                    <span class="animate-float absolute right-[12%] bottom-[16%] text-7xl font-bold text-white/10 [animation-delay:-3s]">π</span>
                    <span class="animate-float absolute top-[58%] left-[10%] text-5xl font-bold text-white/10 [animation-delay:-1.5s]">√</span>

                    <div class="relative grid h-full place-items-center p-10 text-center">
                        <div x-show="mode === 'login'" x-transition.opacity.duration.500ms class="pointer-events-auto col-start-1 row-start-1">
                            <h2 class="text-3xl font-bold text-balance">{{ __('account.slider.new_title') }}</h2>
                            <p class="mx-auto mt-3 max-w-xs text-teal-100">{{ __('account.slider.new_text') }}</p>
                            <button type="button" tabindex="-1" x-on:click="go('register')" class="mt-7 cursor-pointer rounded-full bg-white px-7 py-3 text-sm font-bold text-teal-900 shadow-card transition hover:scale-105">{{ __('account.register.title') }}</button>
                        </div>
                        <div x-show="mode === 'register'" x-cloak x-transition.opacity.duration.500ms class="pointer-events-auto col-start-1 row-start-1">
                            <h2 class="text-3xl font-bold text-balance">{{ __('account.slider.back_title') }}</h2>
                            <p class="mx-auto mt-3 max-w-xs text-teal-100">{{ __('account.slider.back_text') }}</p>
                            <button type="button" tabindex="-1" x-on:click="go('login')" class="mt-7 cursor-pointer rounded-full bg-white px-7 py-3 text-sm font-bold text-teal-900 shadow-card transition hover:scale-105">{{ __('account.login.title') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
