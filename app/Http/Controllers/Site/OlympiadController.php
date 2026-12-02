<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\OlympiadQuestion;
use App\Support\OlympiadAnalysis;
use App\Support\OlympiadConcepts;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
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
     * Filters (all optional, combinable, in the query string so a filtered
     * list can be shared): category, year, round, area, topic, figures, q.
     */
    public function questions(Request $request): View
    {
        $filters = [
            'category' => in_array($request->query('category'), OlympiadQuestion::CATEGORIES, true) ? $request->query('category') : null,
            'year' => $request->integer('year') ?: null,
            'round' => in_array($request->query('round'), OlympiadQuestion::ROUNDS, true) ? $request->query('round') : null,
            'area' => array_key_exists((string) $request->query('area'), OlympiadConcepts::AREAS) ? $request->query('area') : null,
            'topic' => OlympiadConcepts::exists((string) $request->query('topic')) ? $request->query('topic') : null,
            'figures' => $request->boolean('figures'),
            'q' => trim((string) $request->query('q')) ?: null,
        ];

        $questions = OlympiadQuestion::query()
            ->when($filters['category'], fn ($query, string $category) => $query->where('category', $category))
            ->when($filters['year'], fn ($query, int $year) => $query->where('year', $year))
            ->when($filters['round'], fn ($query, string $round) => $query->where('round', $round))
            ->when($filters['area'], fn ($query, string $area) => $query->where('area', $area))
            ->when($filters['topic'], fn ($query, string $topic) => $query->withConcept($topic))
            ->when($filters['figures'], fn ($query) => $query->whereJsonLength('figures', '>', 0))
            ->when($filters['q'], fn ($query, string $text) => $query->where(fn ($query) => $query
                ->where('text_bn', 'like', "%{$text}%")
                ->orWhere('text_en', 'like', "%{$text}%")))
            ->orderByDesc('year')
            ->orderBy('category')
            ->orderByRaw("case round when 'national' then 0 when 'divisional' then 1 when 'regional' then 2 else 3 end")
            ->orderBy('set_key')
            ->orderBy('number')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $this->withConcepts($questions->getCollection());

        return view('site.olympiad.questions', [
            'questions' => $questions,
            'filters' => $filters,
            'years' => OlympiadQuestion::query()->distinct()->orderByDesc('year')->pluck('year'),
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
