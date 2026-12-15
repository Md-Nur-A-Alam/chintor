<?php

namespace Cse\Http\Controllers;

use Cse\Models\Lesson;
use Cse\Models\LessonQuestion;
use Cse\Support\Study;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CSE Pathway lessons: a lecture, teaching slides and practice questions of
 * eight kinds for each topic of a subject.
 */
class LearnController
{
    public function index(): View
    {
        return view('cse::learn.index', [
            'subjects' => Lesson::query()->withCount('questions')->orderBy('subject')->orderBy('position')->get()->groupBy('subject'),
        ]);
    }

    public function show(Request $request, string $subject, string $lesson): View
    {
        $current = Lesson::query()->where('subject', $subject)->where('slug', $lesson)->firstOrFail();
        Study::visited($request->user('cse'), $current->title, 'lesson');
        $siblings = Lesson::query()->where('subject', $subject)->orderBy('position')->get(['id', 'slug', 'title']);
        $position = $siblings->search(fn (Lesson $item): bool => $item->id === $current->id);

        return view('cse::learn.show', [
            'lesson' => $current,
            'slides' => $current->slideList(),
            'questions' => $current->questions->groupBy('type')->sortBy(fn ($group, string $type): int => (int) array_search($type, LessonQuestion::TYPES, true)),
            'siblings' => $siblings,
            'previous' => $position > 0 ? $siblings[$position - 1] : null,
            'next' => $siblings[$position + 1] ?? null,
        ]);
    }
}
