{{-- Bulk question import: upload or paste JSON, check it, then save. The format is explained beside the form. --}}
<x-cse::layout :title="__('cse::ui.panel.tabs.questions')">
    @include('cse::panel._tabs')

    <div class="grid items-start gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('cse.panel.questions.preview') }}" enctype="multipart/form-data" class="rounded-card border border-line bg-surface p-5 shadow-card">
            @csrf
            <h2 class="text-lg font-bold text-ink">{{ __('cse::ui.panel.import.title') }}</h2>
            <p class="mt-1 text-sm text-ink-muted">{{ __('cse::ui.panel.import.intro') }}</p>

            <label class="mt-4 block">
                <span class="mb-1 block text-xs font-semibold text-ink-muted">{{ __('cse::ui.panel.import.file') }}</span>
                <input type="file" name="file" accept=".json,application/json" class="block w-full text-sm text-ink-muted file:me-3 file:min-h-10 file:cursor-pointer file:rounded-xl file:border-0 file:bg-brand file:px-4 file:font-semibold file:text-brand-ink">
            </label>
            <p class="my-3 text-center text-xs font-semibold text-ink-subtle">{{ __('cse::ui.panel.import.or') }}</p>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold text-ink-muted">{{ __('cse::ui.panel.import.paste') }}</span>
                <textarea name="json" rows="14" spellcheck="false" class="w-full rounded-xl border border-line bg-surface p-3 font-mono text-xs text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus/30">{{ old('json') }}</textarea>
            </label>
            <label class="mt-3 flex items-center gap-2 text-sm text-ink-muted">
                <input type="checkbox" name="create_topics" value="1" class="size-4 accent-teal-700" @checked(old('create_topics'))>
                {{ __('cse::ui.panel.import.create_topics') }}
            </label>
            <button type="submit" class="mt-4 inline-flex min-h-11 cursor-pointer items-center rounded-xl bg-accent px-5 font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.panel.import.check') }}</button>
        </form>

        <section class="rounded-card border border-line bg-surface p-5 shadow-card">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-ink">{{ __('cse::ui.panel.import.format') }}</h2>
                <a href="{{ route('cse.panel.questions.sample') }}" class="inline-flex min-h-9 items-center rounded-lg border border-line px-3 text-sm font-semibold text-ink-muted hover:bg-surface-muted">{{ __('cse::ui.panel.import.sample') }}</a>
            </div>
            <ul class="mt-3 space-y-1.5 text-sm text-ink-muted">
                @foreach (__('cse::ui.panel.import.rules') as $rule)
                    <li class="flex gap-2"><span class="text-accent">•</span><span>{!! \Illuminate\Support\Str::inlineMarkdown($rule) !!}</span></li>
                @endforeach
            </ul>
            <pre class="mt-4 max-h-96 overflow-auto rounded-xl bg-teal-950 p-4 text-xs leading-relaxed text-teal-50">{{ $sample }}</pre>
            <h3 class="mt-4 text-sm font-bold text-ink">{{ __('cse::ui.panel.import.topic_list') }}</h3>
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($topics as $topic)
                    <code class="rounded-md bg-surface-muted px-2 py-0.5 text-xs text-ink" title="{{ $topic->name }}">{{ $topic->slug }}</code>
                @endforeach
            </div>
        </section>
    </div>
</x-cse::layout>
