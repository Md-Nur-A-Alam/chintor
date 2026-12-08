@use('App\Support\Localization')

<x-layouts.app :title="__('account.password_reset.new_title')" :noindex="true">
    <x-site.auth-card :title="__('account.password_reset.new_title')">
        <form method="POST" action="{{ Localization::route('account.password.store') }}" class="grid gap-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <x-form.field name="email" type="email" :label="__('account.fields.email')" :value="$email" autocomplete="email" required />
            <x-form.password name="password" :label="__('account.fields.new_password')" :help="__('account.register.password_help')" autocomplete="new-password" minlength="8" autofocus />
            <x-form.password name="password_confirmation" :label="__('account.fields.password_confirmation')" autocomplete="new-password" />

            <x-button type="submit" size="lg" class="mt-2 w-full">{{ __('account.password_reset.save') }}</x-button>
        </form>
    </x-site.auth-card>
</x-layouts.app>
