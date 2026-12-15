<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\OlympiadQuestion;
use App\Support\OlympiadAnalysis;
use App\Support\OlympiadAnimations;
use App\Support\OlympiadConcepts;
use App\Support\OlympiadGuide;
use App\Support\OlympiadQuestionSearch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The Math Olympiad guide: how BdMO works and what it asks (from the past
 * Primary and Junior papers), the full analysis report, a filterable
 * question bank and one page per topic, each pointing to the volume of
 * "তুতুলের অঙ্ক খাতা" that teaches it.
 */
class OlympiadController extends Controller
{
    private const PER_PAGE = 15;

    private const TOPIC_PER_PAGE = 10;

    private const TOP_CONCEPTS = 10;

    private const HEAT_ROWS = 20;

    public function index(): View
    {
        return view('site.olympiad.index', [
            'stats' => $this->stats(),
            'summary' => OlympiadAnalysis::summaryPoints(),
            'books' => $this->volumesByArea(),
            'latest' => OlympiadQuestion::query()
                ->where('round', 'national')
                ->orderByDesc('year')
                ->orderBy('category')
                ->orderBy('number')
                ->limit(4)
                ->get(),
        ]);
    }

    public function analysis(): View
    {
        return view('site.olympiad.analysis', OlympiadAnalysis::render());
    }

    /**
     * The question bank: every filter takes several values, all of them
     * combinable and kept in the query string (see OlympiadQuestionSearch).
     * view=stats shows how the filtered questions spread over topics and years.
     */
    public function questions(Request $request): View
    {
        $search = OlympiadQuestionSearch::fromRequest($request);
        $view = $request->query('view') === 'stats' ? 'stats' : 'list';
        $ids = $search->ids();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $pageIds = array_slice($ids, ($page - 1) * self::PER_PAGE, self::PER_PAGE);
        $models = OlympiadQuestion::query()->whereIn('id', $pageIds)->get()->keyBy('id');

        $questions = (new LengthAwarePaginator(
            new Collection(array_values(array_filter(array_map(fn (int $id) => $models->get($id), $pageIds)))),
            count($ids),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'pageName' => 'page'],
        ))->withQueryString();

        $this->withConcepts($questions->getCollection());

        return view('site.olympiad.questions', [
            'questions' => $questions,
            'search' => $search,
            'view' => $view,
            'analysis' => $view === 'stats' ? $this->spread($search) : null,
            'years' => OlympiadQuestion::query()->distinct()->orderByDesc('year')->pluck('year'),
            'sets' => $this->sets(),
        ]);
    }

    public function topicMap(Request $request): View
    {
        return view('site.olympiad.topic-map', $this->guideData($request));
    }

    public function learningPath(Request $request): View
    {
        return view('site.olympiad.path', $this->guideData($request) + [
            'stages' => collect(OlympiadGuide::CATEGORIES)->mapWithKeys(fn (string $category): array => [$category => OlympiadGuide::stages($category)])->all(),
        ]);
    }

    public function report(): View
    {
        return view('site.olympiad.report', [
            'report' => OlympiadGuide::reportPayload(),
            'method' => OlympiadGuide::stats()['method'] ?? [],
            'yearsCount' => count(OlympiadGuide::stats()['years'] ?? []),
        ]);
    }

    public function roadmap(): View
    {
        return view('site.olympiad.roadmap', [
            'roadmap' => OlympiadGuide::roadmap(),
            'topicNames' => collect(OlympiadConcepts::CONCEPTS)->keys()->mapWithKeys(fn (string $key): array => [$key => OlympiadConcepts::name($key)])->all(),
        ]);
    }

    /**
     * The animated, step-by-step solution of one question: the page the
     * pinned comment of a "প্রতিদিনের অঙ্ক" Facebook post links to.
     */
    public function solution(string $code): View
    {
        $question = OlympiadQuestion::query()->where('code', $code)->firstOrFail();
        $animation = OlympiadAnimations::for($question);
        abort_unless($animation !== null, 404);

        return view('site.olympiad.solution', [
            'question' => $question,
            'animation' => $animation,
            'poster' => OlympiadAnimations::posterUrl($animation['code']),
        ]);
    }

    public function topic(string $concept): View
    {
        abort_unless(OlympiadConcepts::exists($concept), 404);

        $area = OlympiadConcepts::areaOf($concept);

        $questions = OlympiadQuestion::query()
            ->withConcept($concept)
            ->orderByDesc('year')
            ->orderBy('category')
            ->orderBy('number')
            ->paginate(self::TOPIC_PER_PAGE);

        $this->withConcepts($questions->getCollection());

        $byYear = DB::table('olympiad_question_concepts')
            ->join('olympiad_questions', 'olympiad_questions.id', '=', 'olympiad_question_concepts.olympiad_question_id')
            ->where('concept', $concept)
            ->selectRaw('year, category, count(*) as total')
            ->groupBy('year', 'category')
            ->get();

        return view('site.olympiad.topic', [
            'concept' => $concept,
            'area' => $area,
            'questions' => $questions,
            'byYear' => $byYear,
            'related' => collect(OlympiadConcepts::inArea($area))->except($concept),
            'book' => Book::query()->published()->firstWhere('slug', OlympiadConcepts::BOOK_FOR_AREA[$area] ?? ''),
        ]);
    }

    /**
     * Totals, area shares and top topics per category (cached; the data
     * changes only when the question database is imported again).
     *
     * @return array<string, mixed>
     */
    private function stats(): array
    {
        return Cache::remember(OlympiadQuestion::STATS_CACHE_KEY, now()->addHours(6), function (): array {
            $byYear = OlympiadQuestion::query()
                ->selectRaw('year, category, count(*) as total')
                ->groupBy('year', 'category')
                ->get();

            $areas = [];
            $topics = [];

            foreach (OlympiadQuestion::CATEGORIES as $category) {
                $total = OlympiadQuestion::query()->where('category', $category)->count();

                $areas[$category] = OlympiadQuestion::query()
                    ->where('category', $category)
                    ->selectRaw('area, count(*) as total')
                    ->groupBy('area')
                    ->orderByDesc('total')
                    ->pluck('total', 'area')
                    ->map(fn (int $count): int => $total > 0 ? (int) round($count / $total * 100) : 0)
                    ->all();

                $topics[$category] = OlympiadQuestion::query()
                    ->where('category', $category)
                    ->selectRaw('main_concept, count(*) as total')
                    ->groupBy('main_concept')
                    ->orderByDesc('total')
                    ->limit(self::TOP_CONCEPTS)
                    ->pluck('total', 'main_concept')
                    ->all();
            }

            return [
                'total' => OlympiadQuestion::query()->count(),
                'years' => $byYear->pluck('year')->unique()->sort()->values()->all(),
                'by_year' => $byYear->groupBy('year')->map(fn ($rows) => $rows->pluck('total', 'category')->all())->all(),
                'with_figures' => OlympiadQuestion::query()->whereJsonLength('figures', '>', 0)->count(),
                'areas' => $areas,
                'topics' => $topics,
            ];
        });
    }

    /**
     * Published volumes of the book series, keyed by area.
     *
     * @return array<string, Book>
     */
    private function volumesByArea(): array
    {
        $books = Book::query()->published()->whereIn('slug', OlympiadConcepts::BOOK_FOR_AREA)->get()->keyBy('slug');

        return collect(OlympiadConcepts::BOOK_FOR_AREA)
            ->map(fn (string $slug) => $books->get($slug))
            ->filter()
            ->all();
    }

    /**
     * Topic cards of both categories plus the category to open first.
     *
     * @return array<string, mixed>
     */
    private function guideData(Request $request): array
    {
        return [
            'category' => OlympiadGuide::category($request->query('category')),
            'cards' => collect(OlympiadGuide::CATEGORIES)->mapWithKeys(fn (string $category): array => [$category => OlympiadGuide::topicCards($category)])->all(),
            'domains' => collect(OlympiadGuide::CATEGORIES)->mapWithKeys(fn (string $category): array => [$category => OlympiadGuide::domains($category)])->all(),
        ];
    }

    /**
     * Regional and other named sets for the set filter, key => name.
     *
     * @return array<string, string>
     */
    private function sets(): array
    {
        return OlympiadQuestion::query()
            ->whereNotNull('set_key')
            ->select(['set_key', 'set_name'])
            ->distinct()
            ->get()
            ->unique('set_key')
            ->mapWithKeys(fn (OlympiadQuestion $question): array => [$question->set_key => $question->set_name ? $question->translate('set_name') : $question->set_key])
            ->sort()
            ->all();
    }

    /**
     * How the filtered questions spread over topics (ignoring the topic
     * filter, so every topic can be compared) and over years (share of each
     * year's questions carrying the topic, ignoring the year filter too).
     *
     * @return array{total: int, topics: array<string, array{all: int, main: int}>, years: list<int>, heat: array<string, array<int, float>>, year_totals: array<int, int>}
     */
    private function spread(OlympiadQuestionSearch $search): array
    {
        $ids = $search->ids(['topic']);
        $concepts = $this->conceptRows($ids);

        $topics = [];
        foreach ($concepts as $row) {
            $topics[$row->concept] ??= ['all' => 0, 'main' => 0];
            $topics[$row->concept]['all']++;
            $topics[$row->concept]['main'] += (int) $row->is_main;
        }
        uasort($topics, fn (array $a, array $b): int => $b['all'] <=> $a['all']);

        $yearIds = $search->ids(['topic', 'year']);
        $yearOf = OlympiadQuestion::query()->whereIn('id', $yearIds)->pluck('year', 'id');
        $yearTotals = $yearOf->countBy()->sortKeysDesc()->all();
        $counts = [];
        foreach ($this->conceptRows($yearIds) as $row) {
            $counts[$row->concept][$yearOf[$row->olympiad_question_id]] = ($counts[$row->concept][$yearOf[$row->olympiad_question_id]] ?? 0) + 1;
        }

        $heat = [];
        foreach (array_slice(array_keys($topics), 0, self::HEAT_ROWS) as $concept) {
            foreach ($yearTotals as $year => $total) {
                $heat[$concept][$year] = $total > 0 ? ($counts[$concept][$year] ?? 0) / $total : 0.0;
            }
        }

        return [
            'total' => count($ids),
            'topics' => $topics,
            'years' => array_keys($yearTotals),
            'heat' => $heat,
            'year_totals' => $yearTotals,
        ];
    }

    /**
     * @param  list<int>  $ids
     * @return SupportCollection<int, object{olympiad_question_id: int, concept: string, is_main: int}>
     */
    private function conceptRows(array $ids): SupportCollection
    {
        return collect($ids)
            ->chunk(500)
            ->flatMap(fn ($chunk) => DB::table('olympiad_question_concepts')->whereIn('olympiad_question_id', $chunk->all())->get(['olympiad_question_id', 'concept', 'is_main']));
    }

    /**
     * Attach each question's concept keys (one query for the page).
     *
     * @param  Collection<int, OlympiadQuestion>  $questions
     */
    private function withConcepts(Collection $questions): void
    {
        $concepts = DB::table('olympiad_question_concepts')
            ->whereIn('olympiad_question_id', $questions->modelKeys())
            ->orderByDesc('is_main')
            ->get()
            ->groupBy('olympiad_question_id');

        $questions->each(function (OlympiadQuestion $question) use ($concepts): void {
            $question->conceptKeys = $concepts->get($question->id)?->pluck('concept')->all() ?? [];
        });
    }
}
