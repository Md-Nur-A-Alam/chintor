@use('App\Support\Localization')

<x-site.account-shell :title="__('account.exams.title')" :subtitle="__('account.exams.subtitle')">
    @if ($attempts->isEmpty())
        <div class="grid justify-items-center gap-4 rounded-card bg-surface p-10 text-center shadow-card ring-1 ring-line">
            <span class="grid size-14 place-items-center rounded-2xl bg-brand-soft text-brand"><x-icon name="target" class="size-7" /></span>
            <p class="max-w-md text-ink-muted">{{ __('account.exams.empty') }}</p>
            <x-button :href="Localization::route('arena.index')">{{ __('account.dashboard.try_arena') }} <x-icon name="arrow-right" class="size-4" /></x-button>
        </div>
    @else
        <ul class="grid gap-3">
            @foreach ($attempts as $attempt)
                <li class="flex flex-col gap-3 rounded-card bg-surface p-5 shadow-card ring-1 ring-line sm:flex-row sm:items-center sm:justify-between">
                    <span class="min-w-0">
                        <span class="block font-semibold text-ink">{{ $attempt->exam?->translate('title') ?? __('account.exams.practice') }}</span>
                        <span class="block text-sm text-ink-muted">{{ $attempt->student_name }} · {{ Localization::digits($attempt->started_at->format('d/m/Y')) }}</span>
                    </span>

                    <span class="flex shrink-0 items-center gap-4">
                        @if (! $attempt->isSubmitted())
                            <x-badge tone="warning">{{ __('account.exams.in_progress') }}</x-badge>
                            @if ($attempt->deadline_at->isFuture())
                                <x-button :href="Localization::route('arena.attempts.show', ['attempt' => $attempt])" size="sm">{{ __('account.exams.continue') }}</x-button>
                            @endif
                        @elseif ($attempt->resultsArePublished())
                            <span class="text-right">
                                <span class="block text-xl font-bold text-accent-ink">{{ Localization::digits($attempt->scorePercent()) }}%</span>
                                <span class="block text-xs text-ink-subtle">{{ __('account.exams.score', ['correct' => Localization::digits($attempt->correct_count), 'total' => Localization::digits($attempt->totalQuestions())]) }}</span>
                            </span>
                            <x-button :href="Localization::route('arena.attempts.result', ['attempt' => $attempt])" size="sm" variant="secondary">{{ __('account.exams.result') }}</x-button>
                        @else
                            <x-badge>{{ __('account.exams.waiting') }}</x-badge>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>

        <div class="mt-6">{{ $attempts->links() }}</div>
    @endif
</x-site.account-shell>
