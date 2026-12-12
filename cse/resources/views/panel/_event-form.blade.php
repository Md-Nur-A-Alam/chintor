@php
    $field = 'h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus/30';
    $label = 'mb-1 block text-xs font-semibold text-ink-muted';
@endphp
<div class="grid gap-3 sm:grid-cols-2">
    <label class="block sm:col-span-2"><span class="{{ $label }}">{{ __('cse::ui.panel.events.title_field') }}</span>
        <input type="text" name="title" value="{{ old('title', $event->title) }}" required class="{{ $field }}" placeholder="{{ __('cse::ui.panel.events.title_hint') }}"></label>
    <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.events.university') }}</span>
        <input type="text" name="university" value="{{ old('university', $event->university) }}" class="{{ $field }}" list="cse-universities"></label>
    <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.events.kind') }}</span>
        <select name="kind" class="{{ $field }}">@foreach (\Cse\Models\Event::KINDS as $kind)<option value="{{ $kind }}" @selected(old('kind', $event->kind) === $kind)>{{ __("cse::ui.panel.events.kinds.$kind") }}</option>@endforeach</select></label>
    <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.events.date') }}</span>
        <input type="date" name="date" value="{{ old('date', $event->date?->toDateString()) }}" required class="{{ $field }}"></label>
    <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.events.time') }}</span>
        <input type="time" name="time" value="{{ old('time', $event->time) }}" class="{{ $field }}"></label>
    <label class="block sm:col-span-2"><span class="{{ $label }}">{{ __('cse::ui.panel.events.url') }}</span>
        <input type="url" name="url" value="{{ old('url', $event->url) }}" class="{{ $field }}"></label>
    <label class="block sm:col-span-2"><span class="{{ $label }}">{{ __('cse::ui.panel.events.notes') }}</span>
        <textarea name="notes" rows="3" class="w-full rounded-xl border border-line bg-surface p-3 text-sm text-ink">{{ old('notes', $event->notes) }}</textarea></label>
</div>
