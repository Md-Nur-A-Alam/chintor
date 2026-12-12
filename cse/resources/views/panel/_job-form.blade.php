@php
    $field = 'h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus/30';
    $label = 'mb-1 block text-xs font-semibold text-ink-muted';
@endphp
<div class="grid gap-3 sm:grid-cols-2">
    <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.jobs.university') }}</span>
        <input type="text" name="university" value="{{ old('university', $job->university) }}" required class="{{ $field }}" list="cse-universities"></label>
    <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.jobs.university_slug') }}</span>
        <select name="university_slug" class="{{ $field }}">
            <option value="">—</option>
            @foreach ($universities as $university)
                <option value="{{ $university->slug }}" @selected(old('university_slug', $job->university_slug) === $university->slug)>{{ $university->acronym }} — {{ $university->name }}</option>
            @endforeach
        </select></label>
    <label class="block sm:col-span-2"><span class="{{ $label }}">{{ __('cse::ui.panel.jobs.title_field') }}</span>
        <input type="text" name="title" value="{{ old('title', $job->title) }}" required class="{{ $field }}" placeholder="{{ __('cse::ui.panel.jobs.title_hint') }}"></label>
    <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.jobs.department') }}</span>
        <input type="text" name="department" value="{{ old('department', $job->department) }}" class="{{ $field }}"></label>
    <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.jobs.relevance') }}</span>
        <select name="relevance" class="{{ $field }}">@foreach (\Cse\Models\Job::RELEVANCE as $relevance)<option value="{{ $relevance }}" @selected(old('relevance', $job->relevance) === $relevance)>{{ __("cse::ui.panel.jobs.relevances.$relevance") }}</option>@endforeach</select></label>
    <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.jobs.posted_on') }}</span>
        <input type="date" name="posted_on" value="{{ old('posted_on', $job->posted_on?->toDateString()) }}" class="{{ $field }}"></label>
    <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.jobs.deadline') }}</span>
        <input type="date" name="deadline" value="{{ old('deadline', $job->deadline?->toDateString()) }}" class="{{ $field }}"></label>
    <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.jobs.employment') }}</span>
        <input type="text" name="employment" value="{{ old('employment', $job->employment) }}" class="{{ $field }}"></label>
    <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.jobs.salary') }}</span>
        <input type="text" name="salary" value="{{ old('salary', $job->salary) }}" class="{{ $field }}"></label>
    <label class="block sm:col-span-2"><span class="{{ $label }}">{{ __('cse::ui.panel.jobs.deadline_note') }}</span>
        <input type="text" name="deadline_note" value="{{ old('deadline_note', $job->deadline_note) }}" class="{{ $field }}"></label>
    <label class="block sm:col-span-2"><span class="{{ $label }}">{{ __('cse::ui.panel.jobs.requirements') }}</span>
        <textarea name="requirements" rows="5" class="w-full rounded-xl border border-line bg-surface p-3 text-sm text-ink" placeholder="{{ __('cse::ui.panel.jobs.requirements_hint') }}">{{ old('requirements', implode("\n", $job->requirements ?? [])) }}</textarea></label>
    <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.jobs.url') }}</span>
        <input type="url" name="url" value="{{ old('url', $job->url) }}" class="{{ $field }}"></label>
    <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.jobs.source') }}</span>
        <input type="text" name="source" value="{{ old('source', $job->source) }}" class="{{ $field }}" placeholder="{{ __('cse::ui.panel.jobs.source_hint') }}"></label>
</div>
