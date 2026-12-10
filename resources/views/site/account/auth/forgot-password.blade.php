@use('App\Support\Localization')
@use('App\Support\PhoneNumber')

@php
    $hotline = $siteContact['hotline'];
    $whatsapp = PhoneNumber::whatsappUrl($siteContact['whatsapp'] ?? null, __('account.password_reset.whatsapp_message'));
@endphp

<x-layouts.app :title="__('account.password_reset.title')" :noindex="true">
    <x-site.auth-card :title="__('account.password_reset.title')" :subtitle="__('account.password_reset.subtitle')">
        <ol class="grid gap-3 text-sm text-ink-muted">
            @foreach (__('account.password_reset.steps') as $step)
                <li class="flex gap-3">
                    <span class="grid size-6 shrink-0 place-items-center rounded-full bg-brand-soft text-xs font-bold text-brand">{{ Localization::digits($loop->iteration) }}</span>
                    {{ $step }}
                </li>
            @endforeach
        </ol>

        <form method="POST" action="{{ Localization::route('account.password.email') }}" class="mt-6 grid gap-3 rounded-2xl bg-surface-muted/60 p-4 ring-1 ring-line ring-inset">
            @csrf
            <p class="text-sm font-semibold text-ink">{{ __('account.password_reset.request_title') }}</p>
            <p class="-mt-1 text-xs text-ink-muted">{{ __('account.password_reset.request_text') }}</p>
            <input type="tel" name="phone" value="{{ old('phone') }}" inputmode="tel" autocomplete="username" placeholder="01XXXXXXXXX" required aria-label="{{ __('account.fields.phone') }}" class="h-12 rounded-xl bg-surface px-4 text-ink ring-1 ring-line-strong outline-none ring-inset placeholder:text-ink-subtle focus:ring-2 focus:ring-focus">
            @error('phone')<p class="text-sm text-accent-ink">{{ $message }}</p>@enderror
            <x-button type="submit" variant="secondary" class="w-full">{{ __('account.password_reset.request_submit') }}</x-button>
        </form>

        <div class="mt-6 grid gap-3">
            @if ($hotline)
                <x-button :href="'tel:'.PhoneNumber::forTelLink($hotline)" size="lg" class="w-full"><x-icon name="phone" class="size-5" /> {{ Localization::digits($hotline) }}</x-button>
            @endif
            @if ($whatsapp)
                <x-button :href="$whatsapp" variant="secondary" size="lg" class="w-full" target="_blank" rel="noopener"><x-icon name="message" class="size-5" /> WhatsApp</x-button>
            @endif
        </div>

        <x-slot:footer>
            <a href="{{ Localization::route('account.login') }}" class="font-semibold text-accent-ink hover:underline">{{ __('account.password_reset.back') }}</a>
        </x-slot:footer>
    </x-site.auth-card>
</x-layouts.app>
