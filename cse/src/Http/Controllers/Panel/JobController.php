<?php

namespace Cse\Http\Controllers\Panel;

use Cse\Models\Job;
use Cse\Models\University;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Lecturer posts: add a new circular, correct one, or remove it.
 */
class JobController
{
    public function index(): View
    {
        return view('cse::panel.jobs', [
            'jobs' => Job::query()->orderByRaw('deadline is null')->orderByDesc('deadline')->get(),
            'job' => new Job(['relevance' => 'cse']),
            'universities' => University::query()->orderBy('acronym')->get(['slug', 'acronym', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->slugFor($data);

        Job::query()->create($data);

        return redirect()->route('cse.panel.jobs')->with('status', __('cse::ui.panel.saved'));
    }

    public function edit(Job $job): View
    {
        return view('cse::panel.job-edit', [
            'job' => $job,
            'universities' => University::query()->orderBy('acronym')->get(['slug', 'acronym', 'name']),
        ]);
    }

    public function update(Request $request, Job $job): RedirectResponse
    {
        $job->update($this->validated($request));

        return redirect()->route('cse.panel.jobs')->with('status', __('cse::ui.panel.saved'));
    }

    public function destroy(Job $job): RedirectResponse
    {
        $job->delete();

        return redirect()->route('cse.panel.jobs')->with('status', __('cse::ui.panel.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'university' => ['required', 'string', 'max:255'],
            'university_slug' => ['nullable', Rule::exists('cse.cse_universities', 'slug')],
            'title' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'relevance' => ['required', Rule::in(Job::RELEVANCE)],
            'employment' => ['nullable', 'string', 'max:255'],
            'posted_on' => ['nullable', 'date'],
            'deadline' => ['nullable', 'date'],
            'deadline_note' => ['nullable', 'string', 'max:2000'],
            'requirements' => ['nullable', 'string', 'max:5000'],
            'salary' => ['nullable', 'string', 'max:500'],
            'url' => ['nullable', 'url', 'max:500'],
            'source' => ['nullable', 'string', 'max:255'],
        ]);

        $data['requirements'] = collect(preg_split('/\R/', (string) ($data['requirements'] ?? '')))
            ->map(fn (string $line): string => trim($line, " \t-•"))->filter()->values()->all() ?: null;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function slugFor(array $data): string
    {
        $base = Str::limit(Str::slug(($data['university_slug'] ?? $data['university']).'-'.$data['title'].'-'.($data['deadline'] ?? now()->toDateString())), 110, '');
        $slug = $base;
        $suffix = 2;

        while (Job::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
