<?php

namespace Cse\Http\Controllers\Panel;

use Cse\Models\Question;
use Cse\Models\Topic;
use Cse\Support\QuestionImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Bulk import of MCQs from JSON (checked first, saved second) and fixing a
 * single question in place.
 */
class QuestionController
{
    public function create(): View
    {
        return view('cse::panel.questions', [
            'topics' => Topic::query()->orderBy('position')->get(),
            'sample' => $this->sampleJson(),
        ]);
    }

    public function sample(): Response
    {
        return response($this->sampleJson(), 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="cse-questions-sample.json"',
        ]);
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $json = $this->jsonFrom($request);
        if ($json === null) {
            return back()->withErrors(['json' => __('cse::ui.panel.import.nothing')]);
        }

        $check = (new QuestionImport($request->boolean('create_topics')))->check($json);
        if ($check['error']) {
            return back()->withInput(['json' => $json])->withErrors(['json' => $check['error']]);
        }

        return view('cse::panel.questions-preview', [
            'json' => $json,
            'createTopics' => $request->boolean('create_topics'),
            'rows' => $check['rows'],
            'newTopics' => $check['new_topics'],
            'topics' => Topic::query()->get()->keyBy('slug'),
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(['json' => ['required', 'string']]);

        $import = new QuestionImport($request->boolean('create_topics'));
        $check = $import->check((string) $request->input('json'));
        if ($check['error']) {
            return redirect()->route('cse.panel.questions')->withErrors(['json' => $check['error']]);
        }

        $saved = $import->save($check['rows'], $check['new_topics']);

        return redirect()->route('cse.panel.questions')->with('status', __('cse::ui.panel.import.done', ['count' => $saved]));
    }

    public function edit(Question $question): View
    {
        return view('cse::panel.question-edit', ['question' => $question, 'topics' => Topic::query()->orderBy('position')->get()]);
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        $data = $request->validate([
            'topic_slug' => ['required', Rule::exists('cse.cse_topics', 'slug')],
            'kind' => ['required', Rule::in(Question::KINDS)],
            'level' => ['required', 'integer', 'between:1,3'],
            'question' => ['required', 'string'],
            'options' => ['required', 'array', 'min:2', 'max:6'],
            'options.*' => ['required', 'string'],
            'answer' => ['required', 'integer', 'min:0'],
            'explanation' => ['nullable', 'string'],
            'exam' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'string', 'max:12'],
            'source' => ['nullable', 'string', 'max:255'],
            'source_url' => ['nullable', 'url'],
        ]);

        $data['options'] = array_values($data['options']);
        if ($data['answer'] >= count($data['options'])) {
            return back()->withInput()->withErrors(['answer' => __('cse::ui.panel.import.errors.answer')]);
        }

        $question->update($data);

        return redirect()->route('cse.panel.questions.edit', $question)->with('status', __('cse::ui.panel.saved'));
    }

    public function destroy(Question $question): RedirectResponse
    {
        $topic = $question->topic_slug;
        $question->delete();

        return redirect()->route('cse.bank.practice', $topic)->with('status', __('cse::ui.panel.deleted'));
    }

    private function jsonFrom(Request $request): ?string
    {
        $request->validate([
            'file' => ['nullable', 'file', 'max:5000', 'mimetypes:application/json,text/plain'],
            'json' => ['nullable', 'string'],
        ]);

        $json = $request->file('file') ? (string) file_get_contents($request->file('file')->getRealPath()) : (string) $request->input('json');

        return trim($json) === '' ? null : $json;
    }

    private function sampleJson(): string
    {
        return (string) json_encode([
            'defaults' => ['exam' => 'Example University Lecturer (CSE) written test', 'year' => '2026', 'kind' => 'past', 'level' => 2, 'source' => 'Question paper'],
            'questions' => [
                ['topic' => 'operating-system', 'question' => 'Which scheduling algorithm can cause starvation?', 'options' => ['Round robin', 'FCFS', 'Shortest job first', 'None of these'], 'answer' => 'C', 'explanation' => 'Long jobs can wait forever while shorter ones keep arriving.'],
                ['topic' => 'dbms-sql', 'question' => 'Which normal form removes transitive dependency?', 'options' => ['1NF', '2NF', '3NF', 'BCNF'], 'answer' => 2],
                ['topic' => 'dsa', 'question' => 'Worst-case search time in a binary search tree with n nodes?', 'options' => ['O(1)', 'O(log n)', 'O(n)', 'O(n log n)'], 'answer' => 'O(n)', 'level' => 1, 'kind' => 'curated', 'exam' => null, 'year' => null],
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
