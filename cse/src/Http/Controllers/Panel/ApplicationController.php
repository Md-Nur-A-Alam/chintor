<?php

namespace Cse\Http\Controllers\Panel;

use Cse\Models\Application;
use Cse\Models\Job;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The owner's applications as a board: one column per stage, each card
 * with the next step, its date and the paperwork checklist.
 */
class ApplicationController
{
    public function index(): View
    {
        $applications = Application::query()->with('job')->orderByRaw('next_date is null')->orderBy('next_date')->latest('updated_at')->get();

        return view('cse::panel.applications', [
            'columns' => collect(Application::STAGES)->mapWithKeys(fn (string $stage): array => [$stage => $applications->where('stage', $stage)->values()]),
            'jobs' => Job::query()->whereDate('deadline', '>=', today()->toDateString())->orWhereNull('deadline')->orderBy('deadline')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if (! empty($data['job_id']) && (empty($data['university']) || empty($data['post']))) {
            $job = Job::query()->findOrFail($data['job_id']);
            $data['university'] = ($data['university'] ?? null) ?: $job->university;
            $data['post'] = ($data['post'] ?? null) ?: $job->title;
            $data['next_step'] = $data['next_step'] ?? __('cse::ui.applications.apply_by');
            $data['next_date'] = $data['next_date'] ?? $job->deadline;
        }

        abort_if(empty($data['university']) || empty($data['post']), 422);

        Application::query()->create($data + ['stage' => 'planned']);

        return redirect()->route('cse.applications')->with('status', __('cse::ui.panel.saved'));
    }

    public function update(Request $request, Application $application): RedirectResponse
    {
        $application->update($this->validated($request, $application));

        return redirect()->route('cse.applications')->with('status', __('cse::ui.panel.saved'));
    }

    public function destroy(Application $application): RedirectResponse
    {
        $application->delete();

        return redirect()->route('cse.applications')->with('status', __('cse::ui.panel.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Application $application = null): array
    {
        $data = $request->validate([
            'job_id' => ['nullable', 'integer', Rule::exists('cse.cse_jobs', 'id')],
            'university' => [$application ? 'sometimes' : 'nullable', 'string', 'max:255'],
            'post' => [$application ? 'sometimes' : 'nullable', 'string', 'max:255'],
            'stage' => ['sometimes', Rule::in(Application::STAGES)],
            'applied_on' => ['nullable', 'date'],
            'next_step' => ['nullable', 'string', 'max:255'],
            'next_date' => ['nullable', 'date'],
            'checklist' => ['nullable', 'array'],
            'checklist.*' => [Rule::in(Application::CHECKLIST)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($application && $request->has('checklist_sent')) {
            $data['checklist'] = array_values($data['checklist'] ?? []);
        }

        if (($data['stage'] ?? null) === 'applied' && $application && ! $application->applied_on && empty($data['applied_on'])) {
            $data['applied_on'] = today();
        }

        return $data;
    }
}
