<?php

namespace Cse\Support;

use Cse\Models\Admin;
use Cse\Models\Attempt;
use Cse\Models\LessonQuestion;
use Cse\Models\Question;
use Cse\Models\Review;
use Cse\Models\Topic;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The owner's study record: answers in, numbers out (streak, accuracy,
 * daily goal, activity heatmap, weak topics, revision queue).
 */
class Study
{
    /**
     * Lesson subjects and the question-bank topic each belongs to.
     */
    public const LESSON_TOPICS = ['os' => 'operating-system'];

    /**
     * Mark an answer and keep it: it is checked against the stored answer,
     * saved as an attempt and moves the question in the revision queue.
     *
     * @return array{correct: bool, answer: int, due: int}
     */
    public static function record(Admin $admin, string $type, int $questionId, int $choice, string $mode = 'practice'): array
    {
        [$answer, $topicSlug] = self::answerOf($type, $questionId);
        $correct = $choice === $answer;
        $now = now();

        $admin->attempts()->create([
            'question_type' => $type,
            'question_id' => $questionId,
            'topic_slug' => $topicSlug,
            'correct' => $correct,
            'mode' => $mode,
            'answered_at' => $now,
        ]);

        self::schedule($admin, $type, $questionId, $topicSlug, $correct, $now);

        return ['correct' => $correct, 'answer' => $answer, 'due' => self::dueCount($admin)];
    }

    /**
     * The right option and topic of a question, or a 404 when it does not
     * exist or has no single right option.
     *
     * @return array{0: int, 1: ?string}
     */
    private static function answerOf(string $type, int $questionId): array
    {
        if ($type === 'bank') {
            $question = Question::query()->findOrFail($questionId, ['id', 'topic_slug', 'answer']);

            return [(int) $question->answer, $question->topic_slug];
        }

        $question = LessonQuestion::query()->with('lesson:id,subject')->findOrFail($questionId);
        abort_unless($question->isChoice(), 404);

        return [(int) $question->answerIndex(), self::LESSON_TOPICS[$question->lesson?->subject] ?? null];
    }

    /**
     * Wrong: back to box 1, due tomorrow. Right while in the queue: up one
     * box, or out of the queue after the last box. Right and not queued:
     * nothing to do.
     */
    private static function schedule(Admin $admin, string $type, int $questionId, ?string $topicSlug, bool $correct, Carbon $now): void
    {
        $review = $admin->reviews()->where('question_type', $type)->where('question_id', $questionId)->first();

        if (! $correct) {
            $admin->reviews()->updateOrCreate(
                ['question_type' => $type, 'question_id' => $questionId],
                ['topic_slug' => $topicSlug, 'box' => 1, 'due_on' => $now->copy()->addDays(Review::BOX_DAYS[1])->toDateString()],
            );

            return;
        }

        if (! $review) {
            return;
        }

        $box = $review->box + 1;

        if (! isset(Review::BOX_DAYS[$box])) {
            $review->delete();

            return;
        }

        $review->update(['box' => $box, 'due_on' => $now->copy()->addDays(Review::BOX_DAYS[$box])->toDateString()]);
    }

    public static function dueCount(Admin $admin, ?Carbon $today = null): int
    {
        return $admin->reviews()->whereDate('due_on', '<=', ($today ?? today())->toDateString())->count();
    }

    /**
     * Remember the study page the owner is on, for "continue where you left".
     */
    public static function visited(?Admin $admin, string $title, string $kind): void
    {
        $admin?->forceFill(['last_study' => ['title' => $title, 'kind' => $kind, 'url' => request()->fullUrl(), 'at' => now()->toIso8601String()]])->save();
    }

    /**
     * Answers per day (Y-m-d => count) from a day onwards.
     *
     * @return array<string, int>
     */
    public static function perDay(Admin $admin, Carbon $from): array
    {
        return $admin->attempts()
            ->where('answered_at', '>=', $from->copy()->startOfDay())
            ->selectRaw('DATE(answered_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    /**
     * Days in a row with at least one answer, ending today (or yesterday,
     * so the streak is not lost before today's first answer).
     *
     * @param  array<string, int>  $perDay
     */
    public static function streak(array $perDay, ?Carbon $today = null): int
    {
        $day = ($today ?? today())->copy();

        if (! isset($perDay[$day->toDateString()])) {
            $day->subDay();
        }

        $streak = 0;
        while (isset($perDay[$day->toDateString()])) {
            $streak++;
            $day->subDay();
        }

        return $streak;
    }

    /**
     * The few numbers every page shows in its header.
     *
     * @return array{today: int, goal: int, due: int, streak: int}
     */
    public static function header(Admin $admin): array
    {
        $perDay = self::perDay($admin, today()->subDays(400));

        return [
            'today' => $perDay[today()->toDateString()] ?? 0,
            'goal' => max(1, (int) $admin->daily_goal),
            'due' => self::dueCount($admin),
            'streak' => self::streak($perDay),
        ];
    }

    /**
     * Everything the dashboard shows about the owner's study.
     *
     * @return array{today: int, goal: int, streak: int, best_streak: int, due: int, answered: int, accuracy: ?int, accuracy_30: ?int, heatmap: list<list<array{date: string, count: int, future: bool}>>, heatmap_max: int, active_days: int, weak: Collection<int, array{topic: Topic|null, slug: string, total: int, correct: int, accuracy: int}>, last: ?array<string, string>}
     */
    public static function summary(Admin $admin, ?Carbon $today = null): array
    {
        $today = ($today ?? today())->copy();
        $start = $today->copy()->subWeeks(52)->startOfWeek(Carbon::SATURDAY);
        $perDay = self::perDay($admin, $start);

        $totals = $admin->attempts()->selectRaw('COUNT(*) as total, SUM(CASE WHEN correct THEN 1 ELSE 0 END) as right_answers')->first();
        $recent = $admin->attempts()->where('answered_at', '>=', $today->copy()->subDays(29)->startOfDay())
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN correct THEN 1 ELSE 0 END) as right_answers')->first();

        return [
            'today' => $perDay[$today->toDateString()] ?? 0,
            'goal' => max(1, (int) $admin->daily_goal),
            'streak' => self::streak($perDay, $today),
            'best_streak' => self::bestStreak($perDay),
            'due' => self::dueCount($admin, $today),
            'answered' => (int) $totals->total,
            'accuracy' => $totals->total ? (int) round($totals->right_answers / $totals->total * 100) : null,
            'accuracy_30' => $recent->total ? (int) round($recent->right_answers / $recent->total * 100) : null,
            'heatmap' => self::heatmap($perDay, $start, $today),
            'heatmap_max' => max([1, ...array_values($perDay)]),
            'active_days' => count($perDay),
            'weak' => self::weakTopics($admin),
            'last' => $admin->last_study,
        ];
    }

    /**
     * @param  array<string, int>  $perDay
     */
    private static function bestStreak(array $perDay): int
    {
        $best = 0;
        $run = 0;
        $previous = null;

        foreach (collect(array_keys($perDay))->sort()->values() as $day) {
            $date = Carbon::parse($day);
            $run = $previous && $previous->copy()->addDay()->isSameDay($date) ? $run + 1 : 1;
            $best = max($best, $run);
            $previous = $date;
        }

        return $best;
    }

    /**
     * Weeks (columns, Saturday first, as in Bangladesh) of days with their
     * answer counts, for the activity heatmap.
     *
     * @param  array<string, int>  $perDay
     * @return list<list<array{date: string, count: int, future: bool}>>
     */
    private static function heatmap(array $perDay, Carbon $start, Carbon $today): array
    {
        $weeks = [];
        $day = $start->copy();

        while ($day->lte($today)) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $week[] = ['date' => $day->toDateString(), 'count' => $perDay[$day->toDateString()] ?? 0, 'future' => $day->gt($today)];
                $day->addDay();
            }
            $weeks[] = $week;
        }

        return $weeks;
    }

    /**
     * Topics with the lowest accuracy over the last 90 days (at least five
     * answers each), weakest first.
     *
     * @return Collection<int, array{topic: Topic|null, slug: string, total: int, correct: int, accuracy: int}>
     */
    public static function weakTopics(Admin $admin, int $limit = 5): Collection
    {
        $rows = $admin->attempts()
            ->whereNotNull('topic_slug')
            ->where('answered_at', '>=', now()->subDays(90))
            ->selectRaw('topic_slug, COUNT(*) as total, SUM(CASE WHEN correct THEN 1 ELSE 0 END) as right_answers')
            ->groupBy('topic_slug')
            ->havingRaw('COUNT(*) >= 5')
            ->get();

        $topics = Topic::query()->whereIn('slug', $rows->pluck('topic_slug'))->get()->keyBy('slug');

        return $rows
            ->map(fn ($row): array => [
                'topic' => $topics->get($row->topic_slug),
                'slug' => $row->topic_slug,
                'total' => (int) $row->total,
                'correct' => (int) $row->right_answers,
                'accuracy' => (int) round($row->right_answers / $row->total * 100),
            ])
            ->sortBy('accuracy')
            ->take($limit)
            ->values();
    }

    /**
     * Accuracy per topic over all time, for every topic answered at least once.
     *
     * @return array<string, array{total: int, correct: int, accuracy: int}>
     */
    public static function topicAccuracy(Admin $admin): array
    {
        return $admin->attempts()
            ->whereNotNull('topic_slug')
            ->selectRaw('topic_slug, COUNT(*) as total, SUM(CASE WHEN correct THEN 1 ELSE 0 END) as right_answers')
            ->groupBy('topic_slug')
            ->get()
            ->mapWithKeys(fn ($row): array => [$row->topic_slug => [
                'total' => (int) $row->total,
                'correct' => (int) $row->right_answers,
                'accuracy' => (int) round($row->right_answers / $row->total * 100),
            ]])
            ->all();
    }
}
