<x-auth.staff-shell title="পাসওয়ার্ড রিসেটের অনুরোধ" subtitle="আপনার ফোন নম্বর দিন। অ্যাডমিন নতুন পাসওয়ার্ড দিয়ে আপনাকে জানাবেন।" page-title="পাসওয়ার্ড রিসেট">
    <form method="POST" action="{{ route('admin.password.email') }}" class="animate-pop grid gap-4 rounded-card bg-surface p-6 shadow-card ring-1 ring-line sm:p-7">
        @csrf

        @if (session('status'))
            <p role="status" class="rounded-xl bg-brand-soft px-4 py-3 text-sm font-medium text-brand">{{ session('status') }}</p>
        @endif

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
            @error('phone')<span class="text-sm text-accent-ink">{{ $message }}</span>@enderror
        </label>

        <x-button type="submit" size="lg" class="w-full">অনুরোধ পাঠান</x-button>
    </form>

    <p class="mt-6 text-center text-sm"><a href="{{ route('admin.login') }}" class="font-semibold text-accent-ink hover:underline">← লগইন পেজে ফিরে যান</a></p>
</x-auth.staff-shell>
