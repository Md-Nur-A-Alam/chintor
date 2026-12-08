@props([
    'title',
    'subtitle' => null,
])

{{-- Centred card for the customer login, sign-up and password pages. --}}
<section class="relative overflow-hidden">
    <div aria-hidden="true" class="bg-aurora pointer-events-none absolute inset-0"></div>
    <div aria-hidden="true" class="bg-dots pointer-events-none absolute inset-0"></div>

    <div class="container-page relative grid place-items-center py-12 lg:py-20">
        <div class="animate-pop w-full max-w-md">
            <div class="text-center">
                <h1 class="text-3xl font-bold tracking-tight text-balance text-ink sm:text-4xl">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mx-auto mt-3 max-w-sm text-ink-muted">{{ $subtitle }}</p>
                @endif
            </div>

            <div class="mt-8 rounded-[1.5rem] bg-surface p-6 shadow-card ring-1 ring-line sm:p-8">
                @if (session('status'))
                    <p role="status" class="mb-5 rounded-xl bg-brand-soft px-4 py-3 text-sm font-medium text-brand">{{ session('status') }}</p>
                @endif

                {{ $slot }}
            </div>

            @isset($footer)
                <p class="mt-6 text-center text-ink-muted">{{ $footer }}</p>
            @endisset
        </div>
    </div>
</section>
