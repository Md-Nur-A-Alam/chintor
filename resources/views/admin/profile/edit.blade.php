<x-layouts.admin title="আমার প্রোফাইল">
    @php
        $roleLabels = $user->roles->pluck('label');
        $startEditing = $errors->any() || $errors->hasBag('password');
        $details = [
            ['label' => 'অফিস আইডি', 'value' => $user->office_id],
            ['label' => 'যোগদানের তারিখ', 'value' => $user->joined_on?->format('d/m/Y')],
            ['label' => 'মোবাইল নম্বর (লগইন আইডি)', 'value' => $user->phone],
            ['label' => 'ইমেইল', 'value' => $user->email],
            ['label' => 'জন্মতারিখ', 'value' => $user->date_of_birth?->format('d/m/Y')],
        ];
    @endphp

    <x-admin.page-header title="আমার প্রোফাইল" description="আপনার পরিচয় ও যোগাযোগের তথ্য। বদলাতে চাইলে “প্রোফাইল এডিট করুন” চাপুন।" />

    <div
        x-data="{
            editing: @js($startEditing),
            menu: false,
            lightbox: false,
            saved: @js($user->avatar_url),
            photo: @js($user->avatar_url),
            changed: false,
            removeFlag: false,
            pick(event) {
                const file = event.target.files[0];
                if (! file) { return; }
                this.photo = URL.createObjectURL(file);
                this.changed = true;
                this.removeFlag = false;
                this.menu = false;
            },
            remove() {
                this.$refs.file.value = '';
                this.photo = null;
                this.removeFlag = true;
                this.changed = true;
                this.menu = false;
            },
            undo() {
                this.$refs.file.value = '';
                this.photo = this.saved;
                this.removeFlag = false;
                this.changed = false;
            },
        }"
        class="grid gap-6"
    >
        <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="grid gap-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="remove_avatar" x-bind:value="removeFlag ? 1 : 0">
            <input x-ref="file" id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only" tabindex="-1" x-on:change="pick($event)">

            <x-card class="overflow-hidden !p-0">
                <div class="grid md:grid-cols-[minmax(0,1fr)_17rem]">
                    <div class="flex flex-col gap-5 p-5 sm:p-7">
                        <div>
                            <h2 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ $user->name }}</h2>
                            <p class="mt-1 text-base text-ink-muted">{{ $user->designation ?: '—' }}</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @forelse ($roleLabels as $label)
                                    <span class="rounded-full bg-brand-soft px-3 py-1 text-sm font-semibold text-brand">{{ $label }}</span>
                                @empty
                                    <span class="text-sm text-ink-subtle">—</span>
                                @endforelse
                            </div>
                        </div>

                        <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                            @foreach ($details as $detail)
                                <div class="min-w-0">
                                    <dt class="text-ink-subtle">{{ $detail['label'] }}</dt>
                                    <dd class="mt-0.5 truncate font-semibold text-ink">{{ $detail['value'] ?: '—' }}</dd>
                                </div>
                            @endforeach
                        </dl>

                        <div class="mt-auto flex flex-wrap items-center gap-3 pt-1" x-show="! editing">
                            <x-button type="button" x-on:click="editing = true"><x-icon name="pencil" class="size-4" /> প্রোফাইল এডিট করুন</x-button>
                        </div>
                    </div>

                    {{-- Portrait: click (or tap) for the preview / upload / remove menu. --}}
                    <div class="relative p-5 pt-0 md:p-5 md:pl-0">
                        <div class="group relative aspect-[4/5] size-full overflow-hidden rounded-2xl bg-surface-muted ring-1 ring-line md:aspect-auto md:min-h-72">
                            <template x-if="photo">
                                <img x-bind:src="photo" alt="{{ $user->name }}" class="absolute inset-0 size-full object-cover">
                            </template>
                            <template x-if="! photo">
                                <div class="absolute inset-0 grid place-items-center bg-brand text-brand-ink">
                                    <div class="text-center">
                                        <span class="block text-8xl font-bold">{{ mb_strtoupper(mb_substr(trim($user->name), 0, 1)) }}</span>
                                        <span class="mt-2 block text-sm font-semibold opacity-90">ছবি যোগ করুন</span>
                                    </div>
                                </div>
                            </template>

                            <button
                                type="button"
                                x-on:click="menu = ! menu"
                                class="absolute inset-0 grid cursor-pointer place-items-center bg-black/0 text-white transition hover:bg-black/45 focus-visible:bg-black/45"
                                aria-label="ছবি বদলান"
                                x-bind:aria-expanded="menu"
                            >
                                <span class="grid size-12 place-items-center rounded-full bg-black/55 opacity-0 transition group-hover:opacity-100 group-focus-within:opacity-100">
                                    <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l1.5-2h7L17 8h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
                                </span>
                            </button>

                            <span class="pointer-events-none absolute top-3 right-3 grid size-9 place-items-center rounded-full bg-surface text-ink shadow-card ring-1 ring-line">
                                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l1.5-2h7L17 8h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
                            </span>

                            <div x-show="menu" x-cloak x-transition x-on:click.outside="menu = false" x-on:keydown.escape.window="menu = false" class="absolute inset-x-3 bottom-3 z-10 grid gap-1 rounded-xl bg-surface p-1.5 shadow-card ring-1 ring-line">
                                <button type="button" x-show="photo" x-on:click="lightbox = true; menu = false" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-3 py-2.5 text-start text-sm font-semibold text-ink hover:bg-surface-muted"><x-icon name="eye" class="size-4" /> প্রিভিউ</button>
                                <button type="button" x-on:click="$refs.file.click()" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-3 py-2.5 text-start text-sm font-semibold text-ink hover:bg-surface-muted"><x-icon name="upload" class="size-4" /> আপলোড</button>
                                <button type="button" x-show="photo" x-on:click="remove()" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-3 py-2.5 text-start text-sm font-semibold text-accent-ink hover:bg-surface-muted"><x-icon name="trash" class="size-4" /> সরিয়ে দিন</button>
                                <p class="px-3 pt-1 pb-1.5 text-xs text-ink-subtle">jpg, png বা webp, সর্বোচ্চ ২ MB। পোর্ট্রেট ছবি ভালো দেখায়।</p>
                            </div>

                            <div x-show="changed" x-cloak class="absolute inset-x-3 bottom-3 z-20 flex gap-2 rounded-xl bg-surface p-2 shadow-card ring-1 ring-line">
                                <x-button type="submit" size="sm" class="flex-1">সেভ করুন</x-button>
                                <button type="button" x-on:click="undo()" class="cursor-pointer rounded-full px-4 text-sm font-semibold text-ink ring-1 ring-line-strong ring-inset">বাতিল</button>
                            </div>
                        </div>
                        @error('avatar')<p class="mt-2 text-sm text-accent-ink">{{ $message }}</p>@enderror
                    </div>
                </div>
            </x-card>

            <template x-teleport="body">
                <div x-show="lightbox" x-cloak x-on:keydown.escape.window="lightbox = false" x-on:click="lightbox = false" class="fixed inset-0 z-[100] grid cursor-zoom-out place-items-center bg-black/80 p-4" role="dialog" aria-modal="true">
                    <img x-bind:src="photo" alt="{{ $user->name }}" class="max-h-[90dvh] max-w-full rounded-2xl object-contain shadow-card">
                </div>
            </template>

            <x-card title="তথ্য এডিট করুন" x-show="editing" x-cloak>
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
                <p class="mt-4 text-sm text-ink-muted">রোল, পদবি, অফিস আইডি ও যোগদানের তারিখ অ্যাডমিন ঠিক করেন, এখান থেকে বদলানো যায় না।</p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <x-button type="submit" size="lg">প্রোফাইল সেভ করুন</x-button>
                    <a href="{{ route('admin.profile.edit') }}" class="inline-flex min-h-12 items-center rounded-full px-6 text-sm font-semibold text-ink ring-1 ring-line-strong ring-inset hover:bg-surface-muted">বাতিল</a>
                </div>
            </x-card>
        </form>

        <x-card title="পাসওয়ার্ড বদলান" description="অন্তত ৮ অক্ষর। বদলাতে বর্তমান পাসওয়ার্ড লাগবে।" x-show="editing" x-cloak>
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
