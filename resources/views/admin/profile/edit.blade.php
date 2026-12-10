<x-layouts.admin title="আমার প্রোফাইল">
    <x-admin.page-header title="আমার প্রোফাইল" description="নিজের নাম, ছবি ও যোগাযোগের তথ্য এখান থেকে বদলান।" />

    <div class="grid gap-6">
        <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="grid gap-6">
            @csrf
            @method('PUT')

            <x-card title="প্রোফাইল ছবি" description="ছবি না দিলে নামের প্রথম অক্ষর দেখানো হবে।">
                <div class="flex flex-wrap items-center gap-4">
                    <x-avatar :user="$user" size="size-24" class="text-4xl" />
                    <div class="grid gap-1.5">
                        <label for="avatar" class="text-sm font-medium text-ink">নতুন ছবি বেছে নিন</label>
                        <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="text-sm text-ink-muted">
                        <p class="text-xs text-ink-subtle">jpg, png বা webp, সর্বোচ্চ ২ MB।</p>
                        @error('avatar')<p class="text-sm text-accent-ink">{{ $message }}</p>@enderror
                        @if ($user->avatar_url)<x-form.checkbox name="remove_avatar" label="ছবিটি সরিয়ে দিন" />@endif
                    </div>
                </div>
            </x-card>

            <x-card title="ব্যক্তিগত তথ্য">
                <div class="grid gap-4 md:grid-cols-2">
                    <x-form.field name="name" label="পুরো নাম" :value="$user->name" autocomplete="name" required />
                    <div class="grid gap-1.5">
                        <label for="login-phone" class="text-sm font-medium text-ink">মোবাইল নম্বর (লগইন আইডি)</label>
                        <input id="login-phone" type="tel" value="{{ $user->phone }}" readonly disabled class="h-11 w-full cursor-not-allowed rounded-xl bg-surface-muted px-3.5 text-ink-muted ring-1 ring-line ring-inset">
                        <p class="text-xs text-ink-subtle">এই নম্বর দিয়ে লগইন হয়, তাই এখানে বদলানো যায় না। বদলাতে হলে অ্যাডমিনকে বলুন।</p>
                    </div>
                    <x-form.field name="email" label="ইমেইল" type="email" :value="$user->email" autocomplete="email" />
                    <x-form.field name="date_of_birth" label="জন্মতারিখ" type="date" :value="$user->date_of_birth?->toDateString()" />
                </div>
            </x-card>

            <x-card title="অফিস সংক্রান্ত" description="এগুলো অ্যাডমিন ঠিক করেন, এখান থেকে বদলানো যায় না।">
                <dl class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div><dt class="text-ink-subtle">রোল</dt><dd class="mt-1 font-semibold text-ink">{{ $user->roles->pluck('label')->join(', ') ?: '—' }}</dd></div>
                    <div><dt class="text-ink-subtle">পদবি</dt><dd class="mt-1 font-semibold text-ink">{{ $user->designation ?: '—' }}</dd></div>
                    <div><dt class="text-ink-subtle">অফিস আইডি</dt><dd class="mt-1 font-semibold text-ink">{{ $user->office_id ?: '—' }}</dd></div>
                    <div><dt class="text-ink-subtle">যোগদানের তারিখ</dt><dd class="mt-1 font-semibold text-ink">{{ $user->joined_on?->format('d/m/Y') ?: '—' }}</dd></div>
                </dl>
            </x-card>

            <div><x-button type="submit" size="lg">প্রোফাইল সেভ করুন</x-button></div>
        </form>

        <x-card title="পাসওয়ার্ড বদলান" description="অন্তত ৮ অক্ষর। বদলাতে বর্তমান পাসওয়ার্ড লাগবে।">
            <form method="POST" action="{{ route('admin.profile.password') }}" class="grid max-w-md gap-4">
                @csrf
                @method('PUT')
                <x-form.password name="current_password" label="বর্তমান পাসওয়ার্ড" autocomplete="current-password" error-bag="password" />
                <x-form.password name="password" label="নতুন পাসওয়ার্ড" autocomplete="new-password" minlength="8" error-bag="password" />
                <x-form.password name="password_confirmation" label="নতুন পাসওয়ার্ড আবার লিখুন" autocomplete="new-password" error-bag="password" />
                <div><x-button type="submit" variant="brand">পাসওয়ার্ড বদলান</x-button></div>
            </form>
        </x-card>
    </div>
</x-layouts.admin>
