@props([
    'title',
    'subtitle' => null,
    'pageTitle' => null,
])

{{-- Staff sign-in screens: a brand panel on the left (hidden on phones, where a compact banner is used) and the form on the right. --}}
<x-layouts.admin :title="$pageTitle ?? $title">
    <div class="grid min-h-dvh lg:grid-cols-[minmax(0,5fr)_minmax(0,4fr)]">
        <aside class="relative hidden overflow-hidden bg-gradient-to-br from-teal-700 via-teal-800 to-teal-950 p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <div aria-hidden="true" class="bg-dots pointer-events-none absolute inset-0 opacity-30"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-coral-500/25 blur-3xl"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -bottom-32 -left-16 size-[28rem] rounded-full bg-sun-400/15 blur-3xl"></div>
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 select-none">
                <span class="animate-float absolute top-[14%] right-[16%] text-7xl font-bold text-white/10">∑</span>
                <span class="animate-float absolute top-[46%] right-[8%] text-6xl font-bold text-white/10 [animation-delay:-2s]">π</span>
                <span class="animate-float absolute bottom-[20%] left-[12%] text-8xl font-bold text-white/10 [animation-delay:-4s]">√</span>
                <span class="animate-float absolute bottom-[34%] right-[30%] text-5xl font-bold text-white/10 [animation-delay:-1s]">÷</span>
                <span class="animate-float absolute top-[30%] left-[40%] text-5xl font-bold text-white/10 [animation-delay:-3s]">+</span>
            </div>

            <div class="relative inline-flex w-fit rounded-2xl bg-white p-3 shadow-card">
                <x-logo variant="horizontal" class="h-10 w-auto" />
            </div>

            <div class="relative max-w-md">
                <p class="text-sm font-semibold tracking-wide text-sun-300">{{ __('site.brand') }} · স্টাফ পোর্টাল</p>
                <h2 class="mt-3 text-4xl leading-tight font-bold text-balance">{{ __('site.tagline') }}</h2>
                <p class="mt-4 text-lg text-teal-100">লিড, অর্ডার, পেমেন্ট আর কনটেন্ট — পুরো চিন্তর এক জায়গা থেকে সামলান।</p>
            </div>

            <p class="relative text-sm text-teal-200">© {{ now()->year }} {{ __('site.brand') }}</p>
        </aside>

        <main class="relative grid place-items-center px-4 py-10 sm:py-14">
            <div class="w-full max-w-sm">
                <div class="mb-8 flex flex-col items-center text-center">
                    <x-logo variant="stacked" class="h-20 w-auto lg:hidden" />
                    <h1 class="mt-5 text-2xl font-bold text-ink lg:mt-0 lg:text-3xl">{{ $title }}</h1>
                    @if ($subtitle)
                        <p class="mt-1.5 text-sm text-ink-muted">{{ $subtitle }}</p>
                    @endif
                </div>

                {{ $slot }}
            </div>
        </main>
    </div>
</x-layouts.admin>
