@use('App\Support\PhoneNumber')
@use('App\Services\CustomerDevices')
@use('App\Support\Localization')

@php
    $completion = $user->profileCompletion();
    $classOptions = collect(range(1, 12))->mapWithKeys(fn (int $class): array => [$class => __('account.profile.class_option', ['class' => Localization::digits($class)])])->all();
    $hasPassword = filled($user->password);
@endphp

<x-site.account-shell :title="__('account.profile.title')" :subtitle="__('account.profile.subtitle')">
    <div class="grid gap-6">
        <div class="flex items-center gap-4 rounded-card bg-surface p-5 shadow-card ring-1 ring-line">
            <span class="text-sm font-semibold whitespace-nowrap text-ink">{{ __('account.profile.completion', ['percent' => Localization::digits($completion)]) }}</span>
            <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-surface-muted" role="progressbar" aria-valuenow="{{ $completion }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full rounded-full bg-accent transition-all" style="width: {{ $completion }}%"></div>
            </div>
        </div>

        <form method="POST" action="{{ Localization::route('account.profile.update') }}" class="grid gap-6" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <x-card :title="__('account.profile.basic')">
                <div class="mb-5 flex flex-wrap items-center gap-4">
                    <x-avatar :user="$user" size="size-20" class="text-3xl" />
                    <div class="grid gap-1.5">
                        <label for="avatar" class="text-sm font-medium text-ink">{{ __('account.profile.avatar') }}</label>
                        <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="text-sm text-ink-muted">
                        <p class="text-xs text-ink-subtle">{{ __('account.profile.avatar_help') }}</p>
                        @error('avatar')<p class="text-sm text-accent-ink">{{ $message }}</p>@enderror
                        @if ($user->avatar_url)<x-form.checkbox name="remove_avatar" :label="__('account.profile.avatar_remove')" />@endif
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.field name="name" :label="__('account.fields.name')" :value="$user->name" autocomplete="name" required />
                    <div class="grid gap-1.5">
                        <label for="login-phone" class="text-sm font-medium text-ink">{{ __('account.fields.phone') }}</label>
                        <input id="login-phone" type="tel" value="{{ PhoneNumber::forDisplay($user->phone) }}" readonly disabled class="h-11 w-full cursor-not-allowed rounded-xl bg-surface-muted px-3.5 text-ink-muted ring-1 ring-line ring-inset">
                        <p class="text-xs text-ink-subtle">{{ __('account.profile.phone_locked') }}</p>
                    </div>
                    <x-form.field name="email" type="email" :label="__('account.fields.email')" :value="$user->email" autocomplete="email" placeholder="you@example.com" :help="__('account.profile.email_help')" />
                    <x-form.field name="alt_phone" type="tel" :label="__('account.fields.alt_phone')" :value="PhoneNumber::forDisplay($user->alt_phone)" inputmode="tel" placeholder="01XXXXXXXXX" />
                </div>
            </x-card>

            <x-card :title="__('account.profile.student')" :description="__('account.profile.student_help')">
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-form.field name="date_of_birth" type="date" :label="__('account.fields.date_of_birth')" :value="$user->date_of_birth?->format('Y-m-d')" />
                    <x-form.select name="class_level" :label="__('account.fields.class_level')" :options="$classOptions" :value="$user->class_level" placeholder="—" />
                    <x-form.field name="school_name" :label="__('account.fields.school_name')" :value="$user->school_name" />
                </div>
            </x-card>

            <x-card :title="__('account.profile.address')" :description="__('account.profile.address_help')">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.location :district="$user->district" :upazila="$user->upazila" :district-label="__('account.fields.district')" :upazila-label="__('account.fields.upazila')" />
                    <div class="sm:col-span-2">
                        <x-form.textarea name="address" :label="__('account.fields.address')" :value="$user->address" rows="2" autocomplete="street-address" />
                    </div>
                </div>
            </x-card>

            <div><x-button type="submit" size="lg">{{ __('account.profile.save') }}</x-button></div>
        </form>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-card :title="$hasPassword ? __('account.security.change') : __('account.security.title')" :description="$hasPassword ? null : __('account.security.set_first')">
                <form method="POST" action="{{ Localization::route('account.security.update') }}" class="grid gap-4">
                    @csrf
                    @method('PUT')
                    @if ($hasPassword)
                        <x-form.password name="current_password" :label="__('account.fields.current_password')" autocomplete="current-password" error-bag="password" />
                    @endif
                    <x-form.password name="password" :label="__('account.fields.new_password')" :help="__('account.register.password_help')" autocomplete="new-password" minlength="8" error-bag="password" />
                    <x-form.password name="password_confirmation" :label="__('account.fields.password_confirmation')" autocomplete="new-password" error-bag="password" />
                    <div><x-button type="submit" variant="brand">{{ __('account.security.save') }}</x-button></div>
                </form>
            </x-card>

            <x-card :title="__('account.devices.title')" :description="__('account.devices.help', ['limit' => Localization::digits(CustomerDevices::limit())])">
                <p class="mb-3 text-sm font-semibold text-ink">{{ __('account.devices.count', ['used' => Localization::digits($devices->count()), 'limit' => Localization::digits(CustomerDevices::limit())]) }}</p>
                <ul class="grid gap-2 text-sm">
                    @foreach ($devices as $device)
                        <li class="flex items-center justify-between gap-3 rounded-xl bg-surface-muted px-3.5 py-2.5">
                            <span class="flex items-center gap-2 font-medium text-ink">
                                <x-icon name="monitor" class="size-4 text-brand" /> {{ $device->label() }}
                                @if ($device->id === $currentDeviceId)
                                    <x-badge tone="info">{{ __('account.devices.this_device') }}</x-badge>
                                @endif
                            </span>
                            <span class="text-xs text-ink-subtle">{{ __('account.devices.last_used', ['date' => Localization::digits(($device->last_used_at ?? $device->created_at)->format('d/m/Y'))]) }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-card>

        </div>
    </div>
</x-site.account-shell>
