<?php

namespace Cse\Http\Controllers;

use Cse\Http\Middleware\SetLocale;
use Cse\Models\Aggregator;
use Cse\Models\Document;
use Cse\Models\Event;
use Cse\Models\Job;
use Cse\Models\JobHistory;
use Cse\Models\MastersProgram;
use Cse\Models\Question;
use Cse\Models\University;
use Cse\Support\Study;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * CSE Pathway (chintor.com/cse): a separate site, in its own database, for
 * a CSE graduate moving into teaching: lecturer posts at private
 * universities, what they pay and when they hire, and masters admission at
 * BUET, KUET, CUET and RUET.
 */
class SiteController
{
    private const SORTS = ['tier', 'salary', 'name', 'established'];

    private const MIN_SALARIES = [30000, 40000, 50000, 60000, 80000];

    public function dashboard(Request $request): View
    {
        $today = today();
        $universities = University::query()->where('has_cse', true)->get();
        $jobs = Job::query()->orderBy('deadline')->get();
        $timeline = $this->timeline($jobs, MastersProgram::query()->orderBy('position')->get(), Event::query()->whereDate('date', '>=', $today->copy()->subDay()->toDateString())->get(), $today);

        return view('cse::site.dashboard', [
            'today' => $today,
            'study' => Study::summary($request->user('cse'), $today),
            'stats' => [
                'universities' => $universities->count(),
                'portals' => $universities->whereNotNull('career_portal')->count(),
                'open_jobs' => $jobs->filter(fn (Job $job): bool => $job->isOpen($today))->count(),
                'past_questions' => Question::query()->where('kind', 'past')->count(),
            ],
            'next' => collect($timeline)->first(fn (array $event): bool => $event['days'] >= 0),
            'timeline' => array_slice($timeline, 0, 6),
        ]);
    }

    public function universities(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'tier' => in_array((int) $request->query('tier'), University::TIERS, true) ? (int) $request->query('tier') : null,
            'division' => (string) $request->query('division', ''),
            'min_salary' => in_array((int) $request->query('min_salary'), self::MIN_SALARIES, true) ? (int) $request->query('min_salary') : 0,
            'sort' => in_array($request->query('sort'), self::SORTS, true) ? $request->query('sort') : 'tier',
            'all' => $request->boolean('all'),
            'portal' => $request->boolean('portal'),
        ];

        $universities = University::query()
            ->when(! $filters['all'], fn ($query) => $query->where('has_cse', true))
            ->when($filters['portal'], fn ($query) => $query->whereNotNull('career_portal'))
            ->when($filters['tier'], fn ($query, int $tier) => $query->where('tier', $tier))
            ->when($filters['division'] !== '', fn ($query) => $query->where('division', $filters['division']))
            ->when($filters['q'] !== '', function ($query) use ($filters): void {
                $query->where(function ($query) use ($filters): void {
                    foreach (['name', 'acronym', 'city'] as $column) {
                        $query->orWhere($column, 'like', '%'.$filters['q'].'%');
                    }
                });
            })
            ->get()
            ->filter(fn (University $university): bool => ! $filters['min_salary'] || ($university->typicalSalary() ?? 0) >= $filters['min_salary']);

        $universities = match ($filters['sort']) {
            'salary' => $universities->sortByDesc(fn (University $university): int => $university->typicalSalary() ?? 0),
            'name' => $universities->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE),
            'established' => $universities->sortBy(fn (University $university): int => (int) ($university->established ?: 9999)),
            default => $universities->sortBy([['tier', 'asc'], [fn (University $a, University $b): int => ($b->typicalSalary() ?? 0) <=> ($a->typicalSalary() ?? 0)]]),
        };

        return view('cse::site.universities', [
            'insights' => $this->insights(University::query()->where('has_cse', true)->get()),
            'universities' => $universities->values(),
            'filters' => $filters,
            'divisions' => University::query()->whereNotNull('division')->distinct()->orderBy('division')->pluck('division'),
            'minSalaries' => self::MIN_SALARIES,
            'sorts' => self::SORTS,
        ]);
    }

    public function jobs(): View
    {
        return view('cse::site.jobs', [
            'today' => today(),
            'meta' => Document::read('jobs-meta'),
            'jobs' => Job::query()->orderByRaw('deadline is null')->orderBy('deadline')->get(),
            'history' => JobHistory::query()->orderByDesc('posted')->get(),
            'aggregators' => Aggregator::query()->orderBy('position')->get(),
            'portals' => University::query()->where('has_cse', true)->whereNotNull('career_portal')->where('tier', '<=', 2)->orderBy('tier')->orderBy('acronym')->get(),
            'watchable' => University::query()->where('has_cse', true)->orderBy('acronym')->get(['slug', 'acronym', 'career_portal', 'website', 'circular_channels']),
        ]);
    }

    public function masters(Request $request): View
    {
        $programmes = MastersProgram::query()->orderBy('position')->get();
        abort_if($programmes->isEmpty(), 404);

        return view('cse::site.masters', [
            'today' => today(),
            'programmes' => $programmes,
            'selected' => $programmes->firstWhere('slug', $request->query('u')) ?? $programmes->first(),
            'documents' => Document::read('masters-documents')['items'] ?? [],
            'meta' => Document::read('jobs-meta'),
        ]);
    }

    /**
     * Switch the site's language and return to the page it was chosen on.
     */
    public function language(Request $request, string $locale): RedirectResponse
    {
        $request->session()->put(SetLocale::SESSION_KEY, $locale);

        $back = url()->previous();

        return redirect()->to(str_starts_with($back, url('/cse')) ? $back : route('cse.dashboard'));
    }

    /**
     * Job deadlines, the owner's own dates and expected masters windows still
     * ahead, soonest first.
     *
     * @param  Collection<int, Job>  $jobs
     * @param  Collection<int, MastersProgram>  $masters
     * @param  Collection<int, Event>  $dates
     * @return list<array{kind: string, date: Carbon, end: ?Carbon, label: string, url: ?string, confidence: ?string, days: int}>
     */
    private function timeline(Collection $jobs, Collection $masters, Collection $dates, Carbon $today): array
    {
        $events = [];

        foreach ($jobs as $job) {
            if ($job->deadline) {
                $events[] = ['kind' => 'job', 'date' => $job->deadline, 'end' => null, 'label' => "{$job->university}: {$job->title}", 'url' => $job->url, 'confidence' => null];
            }
        }

        foreach ($dates as $date) {
            $events[] = ['kind' => 'event', 'date' => $date->date, 'end' => null, 'label' => trim(($date->university ? "{$date->university}: " : '').$date->title), 'url' => $date->url, 'confidence' => null, 'type' => $date->kind];
        }

        foreach ($masters as $programme) {
            foreach ($programme->expectedWindows() as $window) {
                if ($window['start']) {
                    $events[] = ['kind' => 'masters', 'date' => $window['start'], 'end' => $window['end'], 'label' => "{$programme->acronym} {$window['semester']}", 'url' => $programme->portal, 'confidence' => $window['confidence']];
                }
            }
        }

        $events = array_filter($events, fn (array $event): bool => (int) $today->diffInDays($event['end'] ?? $event['date'], false) >= -1);
        usort($events, fn (array $a, array $b): int => $a['date'] <=> $b['date']);

        return array_values(array_map(fn (array $event): array => $event + ['days' => (int) $today->diffInDays($event['date'], false)], $events));
    }

    /**
     * The lecturer market at a glance: hiring months, typical salary by tier
     * and universities by division.
     *
     * @param  Collection<int, University>  $universities
     * @return array{hiringMonths: array<int, int>, salaryByTier: array<int, int>, byDivision: array<string, int>}
     */
    private function insights(Collection $universities): array
    {
        $hiringMonths = array_fill(1, 12, 0);
        foreach ($universities as $university) {
            foreach ($university->hiringMonths() as $month) {
                $hiringMonths[$month]++;
            }
        }

        return [
            'hiringMonths' => $hiringMonths,
            'salaryByTier' => collect(University::TIERS)->mapWithKeys(fn (int $tier): array => [
                $tier => $this->median($universities->where('tier', $tier)->map->typicalSalary()->filter()->all()),
            ])->all(),
            'byDivision' => $universities->countBy(fn (University $university): string => $university->division ?: 'Other')->sortDesc()->all(),
        ];
    }

    /**
     * @param  array<int, int>  $values
     */
    private function median(array $values): int
    {
        if ($values === []) {
            return 0;
        }

        sort($values);

        return $values[intdiv(count($values), 2)];
    }
}
