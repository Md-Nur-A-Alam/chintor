<x-auth.staff-shell title="স্টাফ লগইন" subtitle="ফোন নম্বর ও পাসওয়ার্ড দিয়ে প্রবেশ করুন">
    <form method="POST" action="{{ route('admin.login.store') }}" class="animate-pop grid gap-4 rounded-card bg-surface p-6 shadow-card ring-1 ring-line sm:p-7">
        @csrf

        @if (session('status'))
            <p role="status" class="rounded-xl bg-brand-soft px-4 py-3 text-sm font-medium text-brand">{{ session('status') }}</p>
        @endif

        @error('phone')
            <p role="alert" class="rounded-xl bg-accent-soft px-4 py-3 text-sm font-medium text-accent-ink">{{ $message }}</p>
        @enderror

        <label class="grid gap-1.5">
            <span class="text-sm font-medium text-ink">ফোন নম্বর</span>
            <input
                type="tel"
                name="phone"
                value="{{ old('phone') }}"
                inputmode="tel"
                autocomplete="username"
                placeholder="01XXXXXXXXX"
                required
                autofocus
                class="h-12 rounded-xl bg-surface px-4 text-ink ring-1 ring-line-strong outline-none ring-inset placeholder:text-ink-subtle focus:ring-2 focus:ring-focus"
            >
        </label>

        <x-form.password name="password" label="পাসওয়ার্ড" autocomplete="current-password" />

        <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
            <label class="inline-flex cursor-pointer items-center gap-2 text-ink-muted">
                <input type="checkbox" name="remember" value="1" class="size-4 accent-[var(--accent)]">
                এই ডিভাইসে লগইন রাখুন
            </label>
            <a href="{{ route('admin.password.request') }}" class="font-semibold text-accent-ink hover:underline">পাসওয়ার্ড ভুলে গেছেন?</a>
        </div>

        <x-button type="submit" size="lg" class="mt-1 w-full">লগইন <x-icon name="arrow-right" class="size-5" /></x-button>
    </form>

    <p class="mt-6 text-center text-xs text-ink-subtle">শুধু অনুমোদিত স্টাফদের জন্য।</p>
</x-auth.staff-shell>
