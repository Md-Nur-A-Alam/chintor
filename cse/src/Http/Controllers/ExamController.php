<?php

namespace Cse\Http\Controllers;

use Cse\Models\Exam;
use Cse\Models\Question;
use Cse\Models\Topic;
use Cse\Support\Study;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Mock exams: questions drawn across topics by their exam weight, a time
 * limit, optional negative marking, then a marked paper and a breakdown.
 */
class ExamController
{
    public function index(Request $request): View
    {
        return view('cse::exam.index', [
            'topics' => Topic::query()->orderBy('position')->get(),
            'history' => $request->user('cse')->hasMany(Exam::class, 'admin_id')->whereNotNull('finished_at')->latest('finished_at')->limit(20)->get(),
            'open' => $request->user('cse')->hasMany(Exam::class, 'admin_id')->whereNull('finished_at')->where('ends_at', '>', now())->latest('started_at')->first(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'topics' => ['nullable', 'array'],
            'topics.*' => ['string', Rule::exists('cse.cse_topics', 'slug')],
            'size' => ['required', 'integer', Rule::in(Exam::SIZES)],
            'minutes' => ['required', 'integer', 'min:5', 'max:180'],
            'negative' => ['required', Rule::in(Exam::NEGATIVE)],
            'source' => ['required', Rule::in(array_keys(Exam::SOURCES))],
        ]);

        $topics = Topic::query()->when($data['topics'] ?? [], fn ($query, array $slugs) => $query->whereIn('slug', $slugs))->get();
        $ids = $this->draw($topics, (int) $data['size'], Exam::SOURCES[$data['source']]);

        if ($ids === []) {
            return back()->withInput()->withErrors(['topics' => __('cse::ui.exam.no_questions')]);
        }

        $exam = Exam::query()->create([
            'admin_id' => $request->user('cse')->getKey(),
            'settings' => ['topics' => $topics->pluck('slug')->all(), 'size' => (int) $data['size'], 'minutes' => (int) $data['minutes'], 'negative' => (float) $data['negative'], 'source' => $data['source']],
            'questions' => $ids,
            'started_at' => now(),
            'ends_at' => now()->addMinutes((int) $data['minutes']),
        ]);

        return redirect()->route('cse.exam.show', $exam);
    }

    public function show(Request $request, Exam $exam): View|RedirectResponse
    {
        $this->authorize($request, $exam);

        if ($exam->isFinished()) {
            return redirect()->route('cse.exam.result', $exam);
        }

        return view('cse::exam.show', ['exam' => $exam, 'questions' => $this->questionsOf($exam)]);
    }

    public function submit(Request $request, Exam $exam): RedirectResponse
    {
        $this->authorize($request, $exam);

        if ($exam->isFinished()) {
            return redirect()->route('cse.exam.result', $exam);
        }

        $given = collect((array) $request->input('answers', []))
            ->only(array_map('strval', $exam->questions))
            ->filter(fn ($choice): bool => is_numeric($choice))
            ->map(fn ($choice): int => (int) $choice);

        $correct = 0;
        $wrong = 0;
        foreach ($given as $questionId => $choice) {
            $result = Study::record($request->user('cse'), 'bank', (int) $questionId, $choice, 'exam');
            $result['correct'] ? $correct++ : $wrong++;
        }

        $exam->update([
            'answers' => $given->all(),
            'correct' => $correct,
            'wrong' => $wrong,
            'score' => $correct - $wrong * (float) $exam->settings['negative'],
            'finished_at' => now(),
        ]);

        return redirect()->route('cse.exam.result', $exam);
    }

    public function result(Request $request, Exam $exam): View|RedirectResponse
    {
        $this->authorize($request, $exam);

        if (! $exam->isFinished()) {
            return redirect()->route('cse.exam.show', $exam);
        }

        $questions = $this->questionsOf($exam);
        $answers = collect($exam->answers ?? [])->mapWithKeys(fn ($choice, $id): array => [(int) $id => (int) $choice]);

        $byTopic = $questions->groupBy('topic_slug')->map(function (Collection $group) use ($answers): array {
            $answered = $group->filter(fn (Question $question): bool => $answers->has($question->id));

            return [
                'topic' => $group->first()->topic,
                'total' => $group->count(),
                'correct' => $answered->filter(fn (Question $question): bool => $answers[$question->id] === (int) $question->answer)->count(),
                'wrong' => $answered->reject(fn (Question $question): bool => $answers[$question->id] === (int) $question->answer)->count(),
            ];
        })->sortBy(fn (array $row): float => $row['correct'] / max(1, $row['total']))->values();

        return view('cse::exam.result', [
            'exam' => $exam,
            'questions' => $questions,
            'answers' => $answers,
            'byTopic' => $byTopic,
            'minutesUsed' => max(1, (int) ceil($exam->started_at->diffInSeconds($exam->finished_at) / 60)),
        ]);
    }

    /**
     * Question ids for an exam: each topic gets a share of the paper by its
     * weight; any shortfall is filled from the rest of the pool.
     *
     * @param  Collection<int, Topic>  $topics
     * @param  list<string>  $kinds
     * @return list<int>
     */
    private function draw(Collection $topics, int $size, array $kinds): array
    {
        $totalWeight = max(1, $topics->sum('weight'));
        $ids = collect();

        foreach ($topics as $topic) {
            $share = (int) round($size * $topic->weight / $totalWeight);
            if ($share > 0) {
                $ids = $ids->merge(Question::query()->where('topic_slug', $topic->slug)->whereIn('kind', $kinds)->inRandomOrder()->limit($share)->pluck('id'));
            }
        }

        $ids = $ids->unique()->take($size);

        if ($ids->count() < $size) {
            $ids = $ids->merge(Question::query()->whereIn('topic_slug', $topics->pluck('slug'))->whereIn('kind', $kinds)
                ->whereNotIn('id', $ids)->inRandomOrder()->limit($size - $ids->count())->pluck('id'));
        }

        return $ids->shuffle()->map(fn ($id): int => (int) $id)->values()->all();
    }

    /**
     * @return Collection<int, Question>
     */
    private function questionsOf(Exam $exam): Collection
    {
        $questions = Question::query()->with('topic')->whereIn('id', $exam->questions)->get()->keyBy('id');

        return collect($exam->questions)->map(fn (int $id): ?Question => $questions->get($id))->filter()->values();
    }

    private function authorize(Request $request, Exam $exam): void
    {
        abort_unless((int) $exam->admin_id === (int) $request->user('cse')->getKey(), 404);
    }
}
