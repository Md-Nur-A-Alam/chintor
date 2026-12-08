@use('App\Support\PhoneNumber')
@use('App\Support\Districts')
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

        <form method="POST" action="{{ Localization::route('account.profile.update') }}" class="grid gap-6">
            @csrf
            @method('PUT')

            <x-card :title="__('account.profile.basic')">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.field name="name" :label="__('account.fields.name')" :value="$user->name" autocomplete="name" required />
                    <x-form.field name="phone" type="tel" :label="__('account.fields.phone')" :value="PhoneNumber::forDisplay($user->phone)" inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX" required />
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
                    <x-form.select name="district" :label="__('account.fields.district')" :options="Districts::options()" :value="$user->district" placeholder="—" />
                    <x-form.field name="upazila" :label="__('account.fields.upazila')" :value="$user->upazila" />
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

            @if ($googleEnabled || $user->google_id)
                <x-card :title="__('account.google.title')">
                    <p class="text-sm text-ink-muted">{{ $user->google_id ? __('account.google.linked') : __('account.google.not_linked') }}</p>
                    @error('google')
                        <p role="alert" class="mt-3 rounded-xl bg-accent-soft px-4 py-3 text-sm font-medium text-accent-ink">{{ $message }}</p>
                    @enderror
                    <div class="mt-4">
                        @if ($user->google_id)
                            <form method="POST" action="{{ Localization::route('account.google.disconnect') }}">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="secondary">{{ __('account.google.disconnect') }}</x-button>
                            </form>
                        @else
                            <x-button :href="route('account.google.redirect', ['locale' => app()->getLocale(), 'connect' => 1])" variant="secondary">{{ __('account.google.connect') }}</x-button>
                        @endif
                    </div>
                </x-card>
            @endif
        </div>
    </div>
</x-site.account-shell>
