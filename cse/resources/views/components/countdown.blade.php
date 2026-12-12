{{-- Days left until a deadline, coloured by urgency. --}}
@props(['days'])
@php
    $tone = match (true) {
        $days === null => 'bg-surface-muted text-ink-muted',
        $days < 0 => 'bg-surface-muted text-ink-subtle',
        $days <= 7 => 'bg-accent-soft text-accent-ink',
        default => 'bg-brand-soft text-brand dark:text-teal-200',
    };
    $text = match (true) {
        $days === null => __('cse::ui.common.no_deadline'),
        $days < 0 => __('cse::ui.common.closed'),
        $days === 0 => __('cse::ui.common.closes_today'),
        default => __('cse::ui.common.days_left', ['count' => $days]),
    };
@endphp
<span {{ $attributes->class("inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold $tone") }}>{{ $text }}</span>
