<?php

namespace Cse\Http\Controllers;

use Cse\Models\Admin;
use Cse\Models\Question;
use Cse\Models\Topic;
use Cse\Support\Study;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The CSE Pathway question bank: subjects with lectures, MCQ practice and
 * the real past questions.
 */
class BankController
{
    private const STATUSES = ['new', 'wrong', 'saved'];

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

    public function topic(Request $request, Topic $topic): View
    {
        Study::visited($request->user('cse'), $topic->displayName(), 'topic');

        return view('cse::bank.topic', [
            'topic' => $topic,
            'kinds' => $topic->questions()->select('kind', DB::raw('count(*) as total'))->groupBy('kind')->pluck('total', 'kind')->map(fn ($total): int => (int) $total)->all(),
            'levels' => $topic->questions()->select('level', DB::raw('count(*) as total'))->groupBy('level')->pluck('total', 'level')->map(fn ($total): int => (int) $total)->all(),
        ]);
    }

    public function practice(Request $request, Topic $topic): View
    {
        $admin = $request->user('cse');
        $level = in_array((int) $request->query('level'), [1, 2, 3], true) ? (int) $request->query('level') : null;
        $kind = in_array($request->query('kind'), Question::KINDS, true) ? $request->query('kind') : null;
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : null;
        $single = $request->integer('question') ?: null;

        Study::visited($admin, $topic->displayName(), 'practice');

        $questions = $topic->questions()
            ->when($single, fn ($query, int $id) => $query->whereKey($id))
            ->when($level, fn ($query, int $level) => $query->where('level', $level))
            ->when($kind, fn ($query, string $kind) => $query->where('kind', $kind))
            ->when($status === 'new', fn ($query) => $query->whereNotIn('id', $admin->attempts()->where('question_type', 'bank')->select('question_id')))
            ->when($status === 'wrong', fn ($query) => $query->whereIn('id', $admin->reviews()->where('question_type', 'bank')->select('question_id')))
            ->when($status === 'saved', fn ($query) => $query->whereIn('id', $this->bookmarks($admin)))
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('cse::bank.practice', [
            'topic' => $topic,
            'questions' => $questions,
            'level' => $level,
            'kind' => $kind,
            'status' => $status,
            'single' => $single,
            'topics' => Topic::query()->orderBy('position')->get(),
            'record' => Study::topicAccuracy($admin)[$topic->slug] ?? null,
            'answered' => $admin->attempts()->where('question_type', 'bank')->where('topic_slug', $topic->slug)->distinct()->count('question_id'),
            'topicTotal' => $topic->questions()->count(),
        ]);
    }

    /**
     * Question ids the owner bookmarked.
     *
     * @return list<int>
     */
    private function bookmarks(Admin $admin): array
    {
        return array_map('intval', (array) ($admin->progress()->where('key', 'bookmarks')->first()?->data ?? []));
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
