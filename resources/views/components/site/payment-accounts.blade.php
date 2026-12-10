@use('App\Enums\PaymentMethod')
@use('App\Models\PaymentAccount')

@props([
    'accounts',
    'required' => false,
])

{{--
    Payment step: the customer first picks how they pay (bKash, Nagad,
    Upay...), then only that method's number, QR code and how-to appear,
    so there is never a doubt where to send the money. Accounts come from
    admin → Payment accounts. Submits "payment_method".
--}}
@php
    $methods = $accounts->pluck('method')->unique()->values();
    $selected = old('payment_method', $methods->count() === 1 ? $methods->first()->value : '');
@endphp

@if ($accounts->isEmpty())
    <p class="rounded-2xl bg-surface-muted p-4 text-sm text-ink-muted">{{ __('site.checkout.no_accounts') }}</p>
    <x-form.select name="payment_method" :label="__('site.checkout.payment_method')" :options="PaymentMethod::options()" placeholder="—" :required="$required" />
@else
    <div x-data="{ method: @js($selected) }" class="grid gap-4">
        <fieldset class="grid gap-2">
            <legend class="mb-1.5 text-sm font-medium text-ink">
                {{ __('site.checkout.choose_method') }}
                @if ($required)
                    <span class="text-accent-ink" aria-hidden="true">*</span>
                @endif
            </legend>
            <div class="flex flex-wrap gap-2">
                @foreach ($methods as $method)
                    <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full px-4 py-2 font-semibold text-ink ring-1 ring-line-strong ring-inset has-checked:bg-brand-soft has-checked:ring-2 has-checked:ring-brand">
                        <input type="radio" name="payment_method" value="{{ $method->value }}" x-model="method" class="size-4 accent-[var(--brand)]" @checked($selected === $method->value) @if ($required) required @endif>
                        {{ $method->label() }}
                    </label>
                @endforeach
            </div>
            @error('payment_method')
                <p class="text-sm text-accent-ink">{{ $message }}</p>
            @enderror
        </fieldset>

        <p x-show="method === ''" class="rounded-2xl bg-surface-muted p-4 text-sm text-ink-muted">{{ __('site.checkout.pick_method_first') }}</p>

        @foreach ($accounts as $account)
            <div x-show="method === @js($account->method->value)" x-cloak x-data="{ copied: false }" class="grid gap-4 rounded-2xl bg-surface-muted p-4 ring-1 ring-line ring-inset sm:grid-cols-[1fr_auto] sm:items-center">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-ink">{{ $account->method->label() }}</span>
                        <span class="rounded-full bg-surface px-2.5 py-0.5 text-xs font-semibold text-accent-ink ring-1 ring-line">{{ PaymentAccount::ACCOUNT_TYPES[$account->account_type] ?? $account->account_type }}</span>
                    </div>
                    <div class="mt-2 flex items-center gap-2">
                        <span class="font-mono text-xl font-semibold tracking-wide text-ink">{{ $account->account_number }}</span>
                        <button
                            type="button"
                            x-on:click="navigator.clipboard.writeText(@js($account->account_number)); copied = true; setTimeout(() => copied = false, 1500)"
                            class="grid size-9 cursor-pointer place-items-center rounded-lg text-ink-subtle ring-1 ring-line hover:text-ink"
                            aria-label="{{ __('site.checkout.copy_number') }}"
                        >
                            <x-icon name="copy" class="size-4" x-show="! copied" />
                            <x-icon name="check" class="size-4 text-brand" x-show="copied" x-cloak />
                        </button>
                    </div>
                    <p class="text-sm text-ink-muted">{{ $account->account_name }}@if ($account->bank_name) · {{ $account->bank_name }}@endif @if ($account->branch) · {{ $account->branch }}@endif</p>
                    @if ($account->account_type === 'personal')
                        <p class="mt-2 text-sm font-medium text-ink">{{ __('site.checkout.send_money_hint', ['method' => $account->method->label()]) }}</p>
                    @endif
                    @if ($account->translate('instructions'))
                        <p class="mt-2 text-xs text-ink-subtle">{{ $account->translate('instructions') }}</p>
                    @endif
                </div>

                @if ($account->qr_code_url)
                    <figure class="justify-self-center sm:justify-self-end">
                        <img src="{{ $account->qr_code_url }}" alt="{{ __('site.checkout.qr_alt', ['method' => $account->method->label()]) }}" class="size-60 max-w-full rounded-2xl bg-white object-contain p-3 ring-1 ring-line sm:size-72" loading="lazy" width="288" height="288">
                        <figcaption class="mt-1 text-center text-xs text-ink-subtle">{{ __('site.checkout.qr_caption') }}</figcaption>
                    </figure>
                @endif
            </div>
        @endforeach
    </div>
@endif
