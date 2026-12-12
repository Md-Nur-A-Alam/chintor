<x-cse::layout :title="__('cse::ui.auth.title')">
    <div class="mx-auto max-w-md py-12">
        <div class="rounded-card border border-line bg-surface p-6 shadow-card sm:p-8">
            <h1 class="text-2xl font-bold text-ink">{{ __('cse::ui.auth.title') }}</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ __('cse::ui.auth.subtitle') }}</p>

            <form method="POST" action="{{ route('cse.login.store') }}" class="mt-6 space-y-4">
                @csrf
                <label class="block">
                    <span class="mb-1 block text-sm font-semibold text-ink-muted">{{ __('cse::ui.auth.email') }}</span>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                           class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus/30">
                    @error('email')<span class="mt-1 block text-sm text-accent">{{ $message }}</span>@enderror
                </label>
                <label class="block">
                    <span class="mb-1 block text-sm font-semibold text-ink-muted">{{ __('cse::ui.auth.password') }}</span>
                    <input type="password" name="password" required autocomplete="current-password"
                           class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus/30">
                </label>
                <label class="flex min-h-10 items-center gap-2 text-sm text-ink-muted">
                    <input type="checkbox" name="remember" value="1" class="size-4 accent-teal-600"> {{ __('cse::ui.auth.remember') }}
                </label>
                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-accent px-5 font-semibold text-on-accent shadow-glow hover:bg-accent-hover">{{ __('cse::ui.auth.submit') }}</button>
            </form>
        </div>
    </div>
</x-cse::layout>
