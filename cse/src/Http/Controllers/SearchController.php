<?php

namespace Cse\Http\Controllers;

use Cse\Models\Document;
use Cse\Models\Job;
use Cse\Models\Lesson;
use Cse\Models\MastersProgram;
use Cse\Models\Material;
use Cse\Models\Question;
use Cse\Models\Topic;
use Cse\Models\University;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The Ctrl+K search: one query across topics, lessons, questions, posts,
 * universities, programmes, notes and materials, grouped by kind.
 */
class SearchController
{
    private const PER_GROUP = 6;

    public function __invoke(Request $request): JsonResponse
    {
        $term = Str::of((string) $request->query('q', ''))->squish()->limit(80, '')->toString();

        if (mb_strlen($term) < 2) {
            return response()->json(['groups' => []]);
        }

        $groups = array_filter([
            'topics' => Topic::query()->tap(fn (Builder $query) => $this->matching($query, ['name', 'name_bn', 'slug'], $term))
                ->withCount('questions')->orderBy('position')->limit(self::PER_GROUP)->get()
                ->map(fn (Topic $topic): array => $this->hit($topic->displayName(), __('cse::ui.search.questions', ['count' => $topic->questions_count]), route('cse.bank.practice', $topic->slug)))->all(),

            'lessons' => Lesson::query()->tap(fn (Builder $query) => $this->matching($query, ['title', 'lecture'], $term))
                ->orderByRaw('CASE WHEN title LIKE ? THEN 0 ELSE 1 END', ['%'.$term.'%'])->orderBy('position')->limit(self::PER_GROUP)->get(['subject', 'slug', 'title', 'lecture'])
                ->map(fn (Lesson $lesson): array => $this->hit($lesson->title, $this->snippet((string) $lesson->lecture, $term) ?: Str::upper($lesson->subject), route('cse.learn.show', [$lesson->subject, $lesson->slug])))->all(),

            'questions' => Question::query()->tap(fn (Builder $query) => $this->matching($query, ['question', 'explanation'], $term))
                ->with('topic')->limit(self::PER_GROUP)->get()
                ->map(fn (Question $question): array => $this->hit(
                    Str::limit($this->plain($question->question), 110),
                    collect([$question->topic?->displayName(), $question->year, $question->exam])->filter()->implode(' · '),
                    route('cse.bank.practice', ['topic' => $question->topic_slug, 'question' => $question->id]),
                ))->all(),

            'jobs' => Job::query()->tap(fn (Builder $query) => $this->matching($query, ['university', 'title', 'department'], $term))
                ->orderByDesc('deadline')->limit(self::PER_GROUP)->get()
                ->map(fn (Job $job): array => $this->hit("{$job->university}: {$job->title}", $job->deadline?->translatedFormat('j M Y') ?? __('cse::ui.common.no_deadline'), route('cse.jobs').'#job-'.$job->id))->all(),

            'universities' => University::query()->tap(fn (Builder $query) => $this->matching($query, ['name', 'acronym', 'city'], $term))
                ->orderBy('acronym')->limit(self::PER_GROUP)->get()
                ->map(fn (University $university): array => $this->hit("{$university->acronym} — {$university->name}", (string) $university->city, route('cse.universities', ['q' => $university->acronym, 'all' => 1])))->all(),

            'masters' => MastersProgram::query()->tap(fn (Builder $query) => $this->matching($query, ['name', 'acronym', 'program'], $term))
                ->orderBy('position')->limit(self::PER_GROUP)->get()
                ->map(fn (MastersProgram $programme): array => $this->hit("{$programme->acronym} — {$programme->name}", (string) $programme->program, route('cse.masters', ['u' => $programme->slug])))->all(),

            'materials' => Material::query()->tap(fn (Builder $query) => $this->matching($query, ['title', 'folder_name', 'folder_name_bn', 'file_name'], $term))
                ->orderBy('title')->limit(self::PER_GROUP)->get()
                ->map(fn (Material $material): array => $this->hit($material->title, $material->folderLabel(), route('cse.materials.view', [$material->folder, $material->file_name])))->all(),

            'notes' => $this->notes($term),
        ]);

        return response()->json(['groups' => collect($groups)->map(fn (array $hits, string $group): array => [
            'key' => $group,
            'label' => __("cse::ui.search.groups.$group"),
            'hits' => array_values($hits),
        ])->values()]);
    }

    /**
     * @param  list<string>  $columns
     */
    private function matching(Builder $query, array $columns, string $term): void
    {
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        $query->where(function (Builder $query) use ($columns, $like): void {
            foreach ($columns as $column) {
                $query->orWhere($column, 'like', $like);
            }
        });
    }

    /**
     * Note pages whose text mentions the term.
     *
     * @return list<array{title: string, detail: string, url: string}>
     */
    private function notes(string $term): array
    {
        $hits = [];

        foreach (Document::read('notes') as $id => $note) {
            foreach ($note['pages'] ?? [] as $page) {
                $snippet = $this->snippet((string) ($page['md'] ?? ''), $term);
                if ($snippet !== '') {
                    $hits[] = $this->hit(($note['title'] ?? $id).' · '.__('cse::ui.guide.notes.page', ['number' => $page['page'] ?? '?']), $snippet, route('cse.notes', $id).'#page-'.($page['page'] ?? ''));
                }

                if (count($hits) >= self::PER_GROUP) {
                    return $hits;
                }
            }
        }

        return $hits;
    }

    /**
     * @return array{title: string, detail: string, url: string}
     */
    private function hit(string $title, string $detail, string $url): array
    {
        return ['title' => $title, 'detail' => $detail, 'url' => $url];
    }

    /**
     * A few words of plain text around the first match, or '' when the text
     * does not contain the term.
     */
    private function snippet(string $text, string $term): string
    {
        $plain = $this->plain($text);
        $at = mb_stripos($plain, $term);

        if ($at === false) {
            return '';
        }

        $start = max(0, $at - 40);

        return ($start > 0 ? '…' : '').Str::limit(mb_substr($plain, $start), 120);
    }

    private function plain(string $markdown): string
    {
        return Str::of($markdown)->replaceMatches('/```.*?```/s', ' ')->replaceMatches('/[*_`]+/', '')->replaceMatches('/[#>|\[\]()$\\\\]+/', ' ')->squish()->toString();
    }
}
