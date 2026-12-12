@php
    $field = 'w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus/30';
    $label = 'mb-1 block text-xs font-semibold text-ink-muted';
    $options = old('options', $question->options);
@endphp
<x-cse::layout :title="__('cse::ui.panel.question.title')">
    @include('cse::panel._tabs')

    <a href="{{ route('cse.bank.practice', $question->topic_slug) }}" class="text-sm font-semibold text-ink-muted hover:underline">← {{ __('cse::ui.bank.back') }}</a>
    <h2 class="mt-2 text-xl font-bold text-ink">{{ __('cse::ui.panel.question.title') }} #{{ $question->id }}</h2>

    <form method="POST" action="{{ route('cse.panel.questions.update', $question) }}" class="mt-4 grid gap-4 rounded-card border border-line bg-surface p-5 shadow-card lg:grid-cols-2"
          x-data="{ options: @js(array_values($options)), answer: {{ (int) old('answer', $question->answer) }} }">
        @csrf
        @method('PUT')
        <div class="space-y-4">
            <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.question.text') }}</span>
                <textarea name="question" rows="5" required class="{{ $field }} py-2">{{ old('question', $question->question) }}</textarea></label>
            <fieldset>
                <legend class="{{ $label }}">{{ __('cse::ui.panel.question.options') }}</legend>
                <template x-for="(option, index) in options" x-bind:key="index">
                    <div class="mb-2 flex items-center gap-2">
                        <label class="flex items-center gap-1 text-xs font-semibold text-ink-muted"><input type="radio" name="answer" x-bind:value="index" x-model.number="answer" class="size-4 accent-emerald-600"><span x-text="String.fromCharCode(65 + index)"></span></label>
                        <input type="text" x-bind:name="`options[${index}]`" x-model="options[index]" required class="{{ $field }} h-10">
                        <button type="button" x-show="options.length > 2" x-on:click="options.splice(index, 1); if (answer >= options.length) answer = 0" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-lg text-ink-subtle hover:bg-surface-muted" aria-label="{{ __('cse::ui.panel.delete') }}">×</button>
                    </div>
                </template>
                <button type="button" x-show="options.length < 6" x-on:click="options.push('')" class="text-sm font-semibold text-accent-ink hover:underline">+ {{ __('cse::ui.panel.question.add_option') }}</button>
                <p class="mt-1 text-xs text-ink-subtle">{{ __('cse::ui.panel.question.answer_hint') }}</p>
            </fieldset>
            <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.question.explanation') }}</span>
                <textarea name="explanation" rows="4" class="{{ $field }} py-2">{{ old('explanation', $question->explanation) }}</textarea></label>
        </div>
        <div class="space-y-4">
            <label class="block"><span class="{{ $label }}">{{ __('cse::ui.archive.subject') }}</span>
                <select name="topic_slug" class="{{ $field }} h-11">@foreach ($topics as $topic)<option value="{{ $topic->slug }}" @selected(old('topic_slug', $question->topic_slug) === $topic->slug)>{{ $topic->name }}</option>@endforeach</select></label>
            <div class="grid grid-cols-2 gap-3">
                <label class="block"><span class="{{ $label }}">{{ __('cse::ui.bank.kind') }}</span>
                    <select name="kind" class="{{ $field }} h-11">@foreach (\Cse\Models\Question::KINDS as $kind)<option value="{{ $kind }}" @selected(old('kind', $question->kind) === $kind)>{{ __("cse::ui.bank.kinds.$kind") }}</option>@endforeach</select></label>
                <label class="block"><span class="{{ $label }}">{{ __('cse::ui.bank.level') }}</span>
                    <select name="level" class="{{ $field }} h-11">@foreach ([1, 2, 3] as $level)<option value="{{ $level }}" @selected((int) old('level', $question->level) === $level)>{{ __("cse::ui.bank.levels.$level") }}</option>@endforeach</select></label>
                <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.question.exam') }}</span>
                    <input type="text" name="exam" value="{{ old('exam', $question->exam) }}" class="{{ $field }} h-11"></label>
                <label class="block"><span class="{{ $label }}">{{ __('cse::ui.archive.year') }}</span>
                    <input type="text" name="year" value="{{ old('year', $question->year) }}" class="{{ $field }} h-11"></label>
            </div>
            <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.materials.source') }}</span>
                <input type="text" name="source" value="{{ old('source', $question->source) }}" class="{{ $field }} h-11"></label>
            <label class="block"><span class="{{ $label }}">{{ __('cse::ui.panel.question.source_url') }}</span>
                <input type="url" name="source_url" value="{{ old('source_url', $question->source_url) }}" class="{{ $field }} h-11"></label>
            <div class="flex flex-wrap gap-2 pt-2">
                <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center rounded-xl bg-accent px-5 font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.today.save') }}</button>
            </div>
        </div>
    </form>

    <form method="POST" action="{{ route('cse.panel.questions.destroy', $question) }}" class="mt-4" x-data x-on:submit="if (! confirm(@js(__('cse::ui.panel.confirm_delete')))) $event.preventDefault()">
        @csrf
        @method('DELETE')
        <button type="submit" class="inline-flex min-h-10 cursor-pointer items-center rounded-xl px-4 text-sm font-semibold text-rose-600 hover:bg-rose-500/10">{{ __('cse::ui.panel.question.delete') }}</button>
    </form>
</x-cse::layout>
