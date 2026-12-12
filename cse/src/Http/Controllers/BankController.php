<?php

namespace Cse\Http\Controllers;

use Cse\Models\Question;
use Cse\Models\Topic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The CSE Pathway question bank: subjects with lectures, MCQ practice and
 * the real past questions.
 */
class BankController
{
    private const PER_PAGE = 20;

    public function index(): View
    {
        $counts = Question::query()
            ->select('topic_slug', 'kind', DB::raw('count(*) as total'))
            ->groupBy('topic_slug', 'kind')
            ->get()
            ->groupBy('topic_slug')
            ->map(fn ($rows): array => $rows->pluck('total', 'kind')->map(fn ($total): int => (int) $total)->all());

        return view('cse::bank.index', [
            'topics' => Topic::query()->orderBy('position')->get(),
            'counts' => $counts,
            'total' => $counts->sum(fn (array $kinds): int => array_sum($kinds)),
        ]);
    }

    public function topic(Topic $topic): View
    {
        return view('cse::bank.topic', [
            'topic' => $topic,
            'kinds' => $topic->questions()->select('kind', DB::raw('count(*) as total'))->groupBy('kind')->pluck('total', 'kind')->map(fn ($total): int => (int) $total)->all(),
            'levels' => $topic->questions()->select('level', DB::raw('count(*) as total'))->groupBy('level')->pluck('total', 'level')->map(fn ($total): int => (int) $total)->all(),
        ]);
    }

    public function practice(Request $request, Topic $topic): View
    {
        $level = in_array((int) $request->query('level'), [1, 2, 3], true) ? (int) $request->query('level') : null;
        $kind = in_array($request->query('kind'), Question::KINDS, true) ? $request->query('kind') : null;

        $questions = $topic->questions()
            ->when($level, fn ($query, int $level) => $query->where('level', $level))
            ->when($kind, fn ($query, string $kind) => $query->where('kind', $kind))
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('cse::bank.practice', [
            'topic' => $topic,
            'questions' => $questions,
            'level' => $level,
            'kind' => $kind,
        ]);
    }

    public function archive(Request $request): View
    {
        $year = (string) $request->query('year', '');
        $topic = (string) $request->query('topic', '');

        $questions = Question::query()
            ->where('kind', 'past')
            ->when($year !== '', fn ($query) => $query->where('year', $year))
            ->when($topic !== '', fn ($query) => $query->where('topic_slug', $topic))
            ->orderByRaw("case when year = 'Undated' then 1 else 0 end")
            ->orderByDesc('year')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('cse::bank.archive', [
            'questions' => $questions,
            'year' => $year,
            'topicSlug' => $topic,
            'years' => Question::query()->where('kind', 'past')->distinct()->orderByDesc('year')->pluck('year'),
            'topics' => Topic::query()->whereIn('slug', Question::query()->where('kind', 'past')->distinct()->pluck('topic_slug'))->orderBy('position')->get(),
        ]);
    }
}
