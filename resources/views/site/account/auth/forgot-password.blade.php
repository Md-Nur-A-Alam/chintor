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
