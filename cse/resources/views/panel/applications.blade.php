<x-cse::layout :title="__('cse::ui.applications.title')">
    @php
        $field = 'h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus/30';
        $label = 'mb-1 block text-xs font-semibold text-ink-muted';
        $tones = ['planned' => 'bg-slate-400', 'applied' => 'bg-sky-500', 'written' => 'bg-amber-500', 'viva' => 'bg-violet-500', 'offer' => 'bg-emerald-500', 'closed' => 'bg-rose-400'];
    @endphp

    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ __('cse::ui.applications.title') }}</h1>
            <p class="mt-1 text-ink-muted">{{ __('cse::ui.applications.intro') }}</p>
        </div>
    </header>

    @if (session('status'))
        <p class="mb-4 rounded-xl bg-emerald-500/10 px-4 py-3 text-sm font-semibold text-emerald-700 ring-1 ring-emerald-500/30 dark:text-emerald-300" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-rose-500/10 px-4 py-3 text-sm text-rose-700 ring-1 ring-rose-500/30 dark:text-rose-300" role="alert">
            <ul class="list-disc ps-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('cse.applications.store') }}" class="mb-6 rounded-card border border-line bg-surface p-5 shadow-card" x-data="{ manual: false }">
        @csrf
        <h2 class="mb-3 text-lg font-bold text-ink">{{ __('cse::ui.applications.add') }}</h2>
        <div class="grid gap-3 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_auto] md:items-end">
            <label class="block" x-show="! manual"><span class="{{ $label }}">{{ __('cse::ui.applications.from_job') }}</span>
                <select name="job_id" class="{{ $field }}" x-bind:disabled="manual">
                    @foreach ($jobs as $job)
                        <option value="{{ $job->id }}">{{ $job->university }} — {{ $job->title }}{{ $job->deadline ? ' ('.$job->deadline->translatedFormat('j M').')' : '' }}</option>
                    @endforeach
                </select></label>
            <div class="grid gap-3 sm:grid-cols-2" x-show="manual" x-cloak>
                <label class="block"><span class="{{ $label }}">{{ __('cse::ui.applications.university') }}</span>
                    <input type="text" name="university" class="{{ $field }}" x-bind:disabled="! manual" list="cse-universities"></label>
                <label class="block"><span class="{{ $label }}">{{ __('cse::ui.applications.post') }}</span>
                    <input type="text" name="post" class="{{ $field }}" x-bind:disabled="! manual"></label>
            </div>
            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm text-ink-muted">
                <input type="checkbox" x-model="manual" class="size-4 accent-[var(--color-brand)]"> {{ __('cse::ui.applications.manual') }}</label>
            <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-xl bg-accent px-5 font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.applications.add') }}</button>
        </div>
    </form>

    <div class="-mx-4 overflow-x-auto px-4 pb-4 sm:mx-0 sm:px-0">
        <div class="grid min-w-[72rem] grid-cols-6 gap-4">
            @foreach ($columns as $stage => $applications)
                <section aria-labelledby="stage-{{ $stage }}" class="flex min-h-40 flex-col rounded-card bg-surface-muted/60 p-3 ring-1 ring-line">
                    <h2 id="stage-{{ $stage }}" class="mb-3 flex items-center gap-2 px-1 text-sm font-bold text-ink">
                        <span class="size-2.5 rounded-full {{ $tones[$stage] }}" aria-hidden="true"></span>
                        {{ __("cse::ui.applications.stages.$stage") }}
                        <span class="ms-auto rounded-full bg-surface px-2 text-xs font-semibold tabular-nums text-ink-muted">{{ $applications->count() }}</span>
                    </h2>
                    <div class="space-y-3">
                        @forelse ($applications as $application)
                            <article class="rounded-xl border border-line bg-surface p-3 shadow-card" x-data="{ open: false }">
                                <p class="text-xs font-semibold text-accent-ink">{{ $application->university }}</p>
                                <h3 class="font-semibold leading-snug text-ink">{{ $application->post }}</h3>
                                @if ($application->next_step || $application->next_date)
                                    <p class="mt-2 text-xs text-ink-muted">{{ $application->next_step }}@if ($application->next_date) · <span class="font-semibold tabular-nums">{{ $application->next_date->translatedFormat('j M') }}</span>@endif</p>
                                @endif
                                @php($done = $application->checklistDone())
                                <div class="mt-2 flex items-center gap-2">
                                    <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-muted" role="progressbar" aria-valuenow="{{ $done }}" aria-valuemin="0" aria-valuemax="{{ count(\Cse\Models\Application::CHECKLIST) }}" aria-label="{{ __('cse::ui.applications.checklist') }}">
                                        <div class="h-full rounded-full bg-brand" style="width: {{ round($done / count(\Cse\Models\Application::CHECKLIST) * 100) }}%"></div>
                                    </div>
                                    <span class="text-[11px] tabular-nums text-ink-subtle">{{ $done }}/{{ count(\Cse\Models\Application::CHECKLIST) }}</span>
                                </div>
                                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="mt-2 inline-flex min-h-9 cursor-pointer items-center text-xs font-semibold text-brand hover:underline dark:text-teal-200">{{ __('cse::ui.panel.edit') }}</button>

                                <div x-show="open" x-cloak class="mt-2 border-t border-line pt-3">
                                    <form method="POST" action="{{ route('cse.applications.update', $application) }}" class="space-y-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="checklist_sent" value="1">
                                        <label class="block"><span class="{{ $label }}">{{ __('cse::ui.applications.stage') }}</span>
                                            <select name="stage" class="{{ $field }}">@foreach (\Cse\Models\Application::STAGES as $option)<option value="{{ $option }}" @selected($application->stage === $option)>{{ __("cse::ui.applications.stages.$option") }}</option>@endforeach</select></label>
                                        <label class="block"><span class="{{ $label }}">{{ __('cse::ui.applications.next_step') }}</span>
                                            <input type="text" name="next_step" value="{{ $application->next_step }}" class="{{ $field }}"></label>
                                        <label class="block"><span class="{{ $label }}">{{ __('cse::ui.applications.next_date') }}</span>
                                            <input type="date" name="next_date" value="{{ $application->next_date?->toDateString() }}" class="{{ $field }}"></label>
                                        <fieldset>
                                            <legend class="{{ $label }}">{{ __('cse::ui.applications.checklist') }}</legend>
                                            <div class="space-y-1">
                                                @foreach (\Cse\Models\Application::CHECKLIST as $item)
                                                    <label class="flex min-h-8 cursor-pointer items-center gap-2 text-sm text-ink">
                                                        <input type="checkbox" name="checklist[]" value="{{ $item }}" @checked(in_array($item, $application->checklist ?? [], true)) class="size-4 accent-[var(--color-brand)]">
                                                        {{ __("cse::ui.applications.items.$item") }}
                                                    </label>
                                                @endforeach
                                            </div>
                                        </fieldset>
                                        <label class="block"><span class="{{ $label }}">{{ __('cse::ui.applications.notes') }}</span>
                                            <textarea name="notes" rows="3" class="w-full rounded-xl border border-line bg-surface p-2 text-sm text-ink">{{ $application->notes }}</textarea></label>
                                        <button type="submit" class="inline-flex min-h-10 w-full cursor-pointer items-center justify-center rounded-xl bg-accent px-4 text-sm font-semibold text-on-accent hover:bg-accent-hover">{{ __('cse::ui.today.save') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('cse.applications.destroy', $application) }}" class="mt-2" x-on:submit="if (! confirm(@js(__('cse::ui.panel.confirm_delete')))) $event.preventDefault()">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-9 w-full cursor-pointer items-center justify-center rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-500/10">{{ __('cse::ui.panel.delete') }}</button>
                                    </form>
                                </div>
                            </article>
                        @empty
                            <p class="rounded-xl border border-dashed border-line px-3 py-6 text-center text-xs text-ink-subtle">{{ __('cse::ui.applications.empty') }}</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    </div>
    @include('cse::panel._universities-list')
</x-cse::layout>
