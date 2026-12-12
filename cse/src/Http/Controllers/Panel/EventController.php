<?php

namespace Cse\Http\Controllers\Panel;

use Cse\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Dates to keep: application deadlines, exams, vivas, results, admissions.
 */
class EventController
{
    public function index(): View
    {
        return view('cse::panel.events', [
            'upcoming' => Event::query()->whereDate('date', '>=', today()->toDateString())->orderBy('date')->orderBy('time')->get(),
            'past' => Event::query()->whereDate('date', '<', today()->toDateString())->orderByDesc('date')->limit(30)->get(),
            'event' => new Event(['kind' => 'deadline', 'date' => today()]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Event::query()->create($this->validated($request));

        return redirect()->route('cse.panel.events')->with('status', __('cse::ui.panel.saved'));
    }

    public function edit(Event $event): View
    {
        return view('cse::panel.event-edit', ['event' => $event]);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $event->update($this->validated($request));

        return redirect()->route('cse.panel.events')->with('status', __('cse::ui.panel.saved'));
    }

    public function destroy(Event $event): RedirectResponse
    {
        $event->delete();

        return redirect()->route('cse.panel.events')->with('status', __('cse::ui.panel.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'university' => ['nullable', 'string', 'max:255'],
            'kind' => ['required', Rule::in(Event::KINDS)],
            'date' => ['required', 'date'],
            'time' => ['nullable', 'date_format:H:i'],
            'url' => ['nullable', 'url', 'max:500'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
