@use('App\Support\AdminNavigation')

@props([
    'title' => 'অ্যাডমিন',
])

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <x-theme-script />

        <title>{{ $title }} | চিন্তর অ্যাডমিন</title>
        <meta name="theme-color" content="#fffbf6">

        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="preload" href="{{ asset('fonts/anek-bangla-bengali.woff2') }}" as="font" type="font/woff2" crossorigin>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-dvh bg-canvas">
        @auth
            @php($navigation = AdminNavigation::for(auth()->user()))

            <div
                x-data="{ sidebarOpen: false, collapsed: localStorage.getItem('adminSidebarCollapsed') === '1' }"
                x-init="$watch('collapsed', value => localStorage.setItem('adminSidebarCollapsed', value ? '1' : '0'))"
                x-bind:style="{ gridTemplateColumns: collapsed ? '4.5rem minmax(0, 1fr)' : '16rem minmax(0, 1fr)' }"
                style="grid-template-columns: 16rem minmax(0, 1fr)"
                class="transition-[grid-template-columns] duration-200 lg:grid"
            >
                {{-- Sidebar: a drawer on phones; on large screens it folds down to an icon rail. --}}
                <aside
                    x-bind:class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                    class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col overflow-hidden border-r border-line bg-surface transition-transform duration-200 lg:sticky lg:top-0 lg:h-dvh lg:w-auto lg:translate-x-0"
                >
                    <a href="{{ route('admin.dashboard') }}" title="চিন্তর অ্যাডমিন" class="flex h-16 shrink-0 items-center gap-3 border-b border-line px-5" x-bind:class="collapsed && 'lg:justify-center lg:px-0'">
                        <x-logo variant="icon" class="h-8 w-auto shrink-0" />
                        <span class="font-semibold whitespace-nowrap text-ink" x-bind:class="collapsed && 'lg:hidden'">চিন্তর অ্যাডমিন</span>
                    </a>

                    <nav aria-label="অ্যাডমিন মেনু" class="flex-1 overflow-x-hidden overflow-y-auto px-3 py-4">
                        @foreach ($navigation as $section)
                            <p class="mt-4 mb-1 px-3 text-xs font-semibold tracking-wide whitespace-nowrap text-ink-subtle first:mt-0" x-bind:class="collapsed && 'lg:hidden'">{{ $section['group'] }}</p>
                            @unless ($loop->first)
                                <div class="mx-3 mt-3 mb-2 hidden border-t border-line" x-bind:class="collapsed && 'lg:block'" aria-hidden="true"></div>
                            @endunless
                            <ul class="grid gap-0.5">
                                @foreach ($section['items'] as $item)
                                    <li>
                                        <a
                                            href="{{ $item['url'] }}"
                                            title="{{ $item['label'] }}"
                                            x-bind:class="collapsed && 'lg:justify-center lg:px-0'"
                                            @if ($item['active']) aria-current="page" @endif
                                            @class([
                                                'flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition-colors',
                                                'bg-accent-soft text-accent-ink' => $item['active'],
                                                'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! $item['active'],
                                            ])
                                        >
                                            <x-icon :name="$item['icon']" class="size-4 shrink-0" x-bind:class="collapsed && 'lg:size-5'" />
                                            <span class="whitespace-nowrap" x-bind:class="collapsed && 'lg:hidden'">{{ $item['label'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endforeach
                    </nav>

                    <div class="grid gap-1 border-t border-line p-3">
                        {{-- Own profile: picture (or the first letter of the name) with name and role. --}}
                        <a
                            href="{{ route('admin.profile.edit') }}"
                            title="আমার প্রোফাইল দেখুন ও এডিট করুন"
                            @class([
                                'flex items-center gap-3 rounded-xl p-2 ring-1 transition-colors hover:bg-accent-soft',
                                'bg-accent-soft ring-accent/40' => request()->routeIs('admin.profile.*'),
                                'bg-surface-muted ring-line' => ! request()->routeIs('admin.profile.*'),
                            ])
                            x-bind:class="collapsed && 'lg:justify-center lg:p-1.5'"
                        >
                            <x-avatar :user="auth()->user()" size="size-10" class="text-base" />
                            <span class="min-w-0" x-bind:class="collapsed && 'lg:hidden'">
                                <span class="block truncate text-sm font-semibold text-ink">{{ auth()->user()->name }}</span>
                                <span class="block truncate text-xs text-ink-subtle">{{ auth()->user()->roles->pluck('label')->join(', ') ?: 'প্রোফাইল এডিট' }}</span>
                            </span>
                        </a>
                    </div>
                </aside>

                {{-- Fold / unfold arrow sitting on the sidebar's edge (large screens). --}}
                <button
                    type="button"
                    x-on:click="collapsed = ! collapsed"
                    x-bind:style="collapsed ? 'left: 3.625rem' : 'left: 15.125rem'"
                    x-bind:title="collapsed ? 'সাইডবার খুলুন' : 'সাইডবার ছোট করুন'"
                    class="fixed top-[1.125rem] z-50 hidden size-7 cursor-pointer place-items-center rounded-full bg-surface text-ink-muted shadow-card ring-1 ring-line transition-[left] duration-200 hover:bg-accent-soft hover:text-accent-ink lg:grid"
                >
                    <x-icon name="chevron-left" class="size-4 transition-transform" x-bind:class="collapsed && 'rotate-180'" />
                    <span class="sr-only" x-text="collapsed ? 'সাইডবার খুলুন' : 'সাইডবার ছোট করুন'">সাইডবার ছোট করুন</span>
                </button>

                <div x-show="sidebarOpen" x-cloak x-on:click="sidebarOpen = false" class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>

                <div class="min-w-0">
                    @if (session()->has(\App\Http\Controllers\Admin\Developer\StaffAccessController::ImpersonatorKey))
                        {{-- A developer is viewing the panel as this staff member. --}}
                        <div class="flex flex-wrap items-center justify-center gap-3 bg-sun-400 px-4 py-2 text-sm font-semibold text-teal-950">
                            <x-icon name="switch" class="size-4" />
                            আপনি এখন {{ auth()->user()->name }}-এর প্রোফাইলে আছেন
                            <form method="POST" action="{{ route('admin.impersonation.stop') }}">
                                @csrf
                                <button type="submit" class="cursor-pointer rounded-full bg-teal-950 px-3 py-1 text-xs text-white">নিজের প্রোফাইলে ফিরুন</button>
                            </form>
                        </div>
                    @endif

                    <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-line bg-canvas/85 px-4 backdrop-blur sm:px-6">
                        <button type="button" x-on:click="sidebarOpen = true" class="grid size-10 place-items-center rounded-full ring-1 ring-line lg:hidden">
                            <x-icon name="menu" class="size-5" />
                            <span class="sr-only">মেনু খুলুন</span>
                        </button>

                        <a href="{{ \App\Support\Localization::route('home') }}" target="_blank" class="hidden items-center gap-1.5 text-sm text-ink-muted hover:text-ink sm:inline-flex">
                            ওয়েবসাইট দেখুন <x-icon name="external" class="size-4" />
                        </a>

                        <div class="flex items-center gap-2 sm:gap-3">
                            <a href="{{ route('admin.guide') }}" class="hidden items-center gap-1.5 rounded-full px-3 py-2 text-sm font-medium text-ink-muted hover:bg-surface-muted hover:text-ink md:inline-flex">
                                <x-icon name="help" class="size-4" /> নির্দেশিকা
                            </a>
                            @can('settings.manage')
                                <form method="POST" action="{{ route('admin.cache.refresh') }}" class="group relative" onsubmit="return confirm('ক্যাশ রিফ্রেশ করবেন?')">
                                    @csrf
                                    <button type="submit" class="inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-full px-3 text-sm font-medium text-ink-muted ring-1 ring-line ring-inset hover:bg-surface-muted hover:text-ink" aria-describedby="update-hint">
                                        <x-icon name="switch" class="size-4" /> ক্যাশ রিফ্রেশ
                                    </button>
                                    <span id="update-hint" role="tooltip" class="pointer-events-none invisible absolute top-full right-0 z-30 mt-2 w-64 rounded-xl bg-surface-raised p-3 text-xs leading-relaxed text-ink opacity-0 shadow-card ring-1 ring-line transition group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
                                        সব ক্যাশ পুরো পরিষ্কার করে (optimize:clear), তারপর নতুন করে বানায় (optimize)। সার্ভারে git pull করার পর এই বাটন একবার চাপুন, তাহলে নতুন কোড সাথে সাথে চালু হবে। ডেটাবেসের মাইগ্রেশন এখান থেকে চলে না।
                                    </span>
                                </form>
                            @endcan
                            <a href="{{ route('admin.profile.edit') }}" title="আমার প্রোফাইল" class="rounded-full ring-2 ring-transparent hover:ring-accent"><x-avatar :user="auth()->user()" size="size-10" class="text-base" /></a>
                            <x-admin.notification-bell />
                            <x-admin.language-switcher />
                            <div class="hidden sm:block"><x-theme-switcher /></div>
                            <form method="POST" action="{{ route('admin.logout') }}">
                                @csrf
                                <x-button type="submit" variant="secondary" size="sm">
                                    <x-icon name="logout" class="size-4" /> লগআউট
                                </x-button>
                            </form>
                        </div>
                    </header>

                    <main class="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 lg:py-8">
                        <x-admin.flash />
                        {{ $slot }}
                    </main>
                </div>
            </div>
        @else
            <x-admin.language-switcher class="fixed top-4 right-4 z-50" />
            <main>{{ $slot }}</main>
        @endauth

        {{ $scripts ?? '' }}
    </body>
</html>
