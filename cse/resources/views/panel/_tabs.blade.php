{{-- Owner panel sections, and the flash message after a save. --}}
<div class="mb-6">
    <p class="text-sm font-semibold text-ink-subtle">{{ __('cse::ui.panel.title') }}</p>
    <nav aria-label="{{ __('cse::ui.panel.title') }}" class="mt-2 flex flex-wrap gap-2">
        @foreach (['questions', 'materials', 'events', 'jobs'] as $section)
            @php($active = request()->routeIs("cse.panel.$section", "cse.panel.$section.*"))
            <a href="{{ route("cse.panel.$section") }}" @if ($active) aria-current="page" @endif
               @class(['inline-flex min-h-10 items-center rounded-full px-4 text-sm font-semibold ring-1', 'bg-brand text-brand-ink ring-brand' => $active, 'bg-surface text-ink-muted ring-line hover:text-ink' => ! $active])>{{ __("cse::ui.panel.tabs.$section") }}</a>
        @endforeach
    </nav>
    @if (session('status'))
        <p class="mt-4 rounded-xl bg-emerald-500/10 px-4 py-3 text-sm font-semibold text-emerald-700 ring-1 ring-emerald-500/30 dark:text-emerald-300" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="mt-4 rounded-xl bg-rose-500/10 px-4 py-3 text-sm text-rose-700 ring-1 ring-rose-500/30 dark:text-rose-300" role="alert">
            <ul class="list-disc ps-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
</div>
