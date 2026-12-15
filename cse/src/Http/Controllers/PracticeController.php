<?php

namespace Cse\Http\Controllers;

use Cse\Models\LessonQuestion;
use Cse\Models\Question;
use Cse\Models\Review;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Practice beyond the topic pages: the spaced-repetition revision queue and
 * flashcards for spoken and written answers (viva, short, written).
 */
class PracticeController
{
    private const REVIEW_BATCH = 40;

    public const FLASH_TYPES = ['viva', 'short', 'written', 'numerical'];

    public function review(Request $request): View
    {
        $admin = $request->user('cse');
        $due = $admin->reviews()->whereDate('due_on', '<=', today()->toDateString())->orderBy('due_on')->orderBy('box')->limit(self::REVIEW_BATCH)->get();

        $bank = Question::query()->with('topic')->whereIn('id', $due->where('question_type', 'bank')->pluck('question_id'))->get()->keyBy('id');
        $lesson = LessonQuestion::query()->whereIn('id', $due->where('question_type', 'lesson')->pluck('question_id'))->get()->keyBy('id');

        $items = $due->map(fn (Review $review): ?array => match ($review->question_type) {
            'bank' => $bank->has($review->question_id) ? ['type' => 'bank', 'question' => $bank[$review->question_id], 'box' => $review->box] : null,
            default => $lesson->has($review->question_id) ? ['type' => 'lesson', 'question' => $lesson[$review->question_id], 'box' => $review->box] : null,
        })->filter()->values();

        return view('cse::practice.review', [
            'items' => $items,
            'dueTotal' => $admin->reviews()->whereDate('due_on', '<=', today()->toDateString())->count(),
            'queued' => $admin->reviews()->count(),
            'upcoming' => $admin->reviews()->whereDate('due_on', '>', today()->toDateString())
                ->selectRaw('due_on, COUNT(*) as total')->groupBy('due_on')->orderBy('due_on')->limit(7)->get(),
            'boxes' => $admin->reviews()->selectRaw('box, COUNT(*) as total')->groupBy('box')->pluck('total', 'box')->map(fn ($total): int => (int) $total)->all(),
        ]);
    }

    public function flashcards(Request $request): View
    {
        $type = in_array($request->query('type'), self::FLASH_TYPES, true) ? $request->query('type') : null;

        $cards = LessonQuestion::query()
            ->with('lesson:id,title,subject,slug')
            ->whereIn('type', $type ? [$type] : self::FLASH_TYPES)
            ->orderBy('lesson_id')
            ->orderBy('position')
            ->get();

        return view('cse::practice.flashcards', [
            'cards' => $cards,
            'type' => $type,
            'counts' => LessonQuestion::query()->whereIn('type', self::FLASH_TYPES)->selectRaw('type, COUNT(*) as total')->groupBy('type')->pluck('total', 'type')->map(fn ($total): int => (int) $total)->all(),
        ]);
    }
}
