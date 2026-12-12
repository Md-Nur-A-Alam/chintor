<?php

namespace Cse\Http\Controllers;

use Cse\Models\Attempt;
use Cse\Support\Study;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The owner's study record: each answer as it is given, and the daily goal.
 */
class StudyController
{
    public function attempt(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(Attempt::TYPES)],
            'id' => ['required', 'integer', 'min:1'],
            'choice' => ['required', 'integer', 'min:0', 'max:9'],
            'mode' => ['nullable', Rule::in(Attempt::MODES)],
        ]);

        return response()->json(
            Study::record($request->user('cse'), $data['type'], (int) $data['id'], (int) $data['choice'], $data['mode'] ?? 'practice'),
        );
    }

    public function goal(Request $request): RedirectResponse
    {
        $data = $request->validate(['daily_goal' => ['required', 'integer', 'min:5', 'max:500']]);

        $request->user('cse')->update($data);

        return back()->with('status', __('cse::ui.today.goal_saved'));
    }
}
