{{-- Switches between the two developer guides. --}}
@php
    $guides = [
        ['admin.developer.guide', 'code', 'কোড ও আর্কিটেকচার'],
        ['admin.developer.git-guide', 'route', 'GitHub ও Hostinger'],
    ];
@endphp
<nav aria-label="গাইড" class="mb-6 flex flex-wrap gap-2">
    @foreach ($guides as [$route, $icon, $label])
        @php($active = request()->routeIs($route))
        <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
           @class([
               'inline-flex min-h-10 items-center gap-2 rounded-full px-4 text-sm font-semibold ring-1 transition-colors',
               'bg-accent-soft text-accent-ink ring-accent/40' => $active,
               'bg-surface text-ink-muted ring-line hover:bg-surface-muted hover:text-ink' => ! $active,
           ])>
            <x-icon :name="$icon" class="size-4" />
            {{ $label }}
        </a>
    @endforeach
</nav>
