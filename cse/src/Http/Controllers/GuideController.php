<?php

namespace Cse\Http\Controllers;

use Cse\Models\Document;
use Cse\Models\Lesson;
use Cse\Models\Material;
use Cse\Models\Topic;
use Cse\Support\Study;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The guides of CSE Pathway, kept as documents in the database: the study
 * planner, the syllabus topic list, the two preparation maps, the lecture
 * notes and the list of study materials.
 */
class GuideController
{
    private const PREP = ['lecturer' => 'prep-lecturer', 'masters' => 'prep-masters'];

    /**
     * The planner as a roadmap: subjects in their study order on a timeline,
     * each with how much of its question bank the owner has practised and
     * how well.
     */
    public function planner(Request $request): View
    {
        $planner = Document::read('planner');
        abort_if($planner === [], 404);

        $today = today()->toDateString();
        $accuracy = Study::topicAccuracy($request->user('cse'));
        $topics = Topic::query()->withCount('questions')->get()->keyBy('slug');

        $subjects = collect($planner['subjects'] ?? [])->map(function (array $subject) use ($accuracy, $topics, $today): array {
            $slugs = collect($subject['links'] ?? [])
                ->merge(collect($subject['topics'] ?? [])->flatMap(fn (array $topic): array => $topic['links'] ?? []))
                ->map(fn (array $link): ?string => preg_match('#^/bank/qbank\?topic=([a-z0-9-]+)#', (string) ($link['href'] ?? ''), $match) ? $match[1] : null)
                ->filter(fn (?string $slug): bool => $slug !== null && $topics->has($slug))->unique()->values();
            $answered = $slugs->sum(fn (string $slug): int => $accuracy[$slug]['total'] ?? 0);
            $correct = $slugs->sum(fn (string $slug): int => $accuracy[$slug]['correct'] ?? 0);

            return $subject + [
                'state' => match (true) {
                    $subject['end'] < $today => 'past',
                    $subject['start'] <= $today => 'now',
                    default => 'next',
                },
                'bank' => $slugs->map(fn (string $slug): Topic => $topics[$slug])->all(),
                'answered' => $answered,
                'accuracy' => $answered > 0 ? (int) round($correct / $answered * 100) : null,
            ];
        });

        $total = max(1, (int) $subjects->sum('days'));
        $elapsed = min($total, max(0, (int) Carbon::parse($planner['start'])->diffInDays(today(), false) + 1));

        return view('cse::guide.planner', [
            'planner' => $planner,
            'subjects' => $subjects,
            'today' => $today,
            'elapsed' => $elapsed,
            'total' => $total,
        ]);
    }

    public function plannerSubject(string $subject): View
    {
        $planner = Document::read('planner');
        $entry = collect($planner['subjects'] ?? [])->firstWhere('id', $subject);
        abort_if($entry === null, 404);

        $lessons = Lesson::query()->get(['subject', 'slug'])->mapWithKeys(fn (Lesson $lesson): array => ["{$lesson->subject}/{$lesson->slug}" => true]);
        $topics = Topic::query()->pluck('slug')->flip();

        $entry['topics'] = array_map(function (array $topic) use ($lessons, $topics): array {
            $topic['links'] = array_values(array_filter(array_map(fn (array $link): ?array => $this->resolveLink($link, $lessons, $topics), $topic['links'] ?? [])));

            return $topic;
        }, $entry['topics'] ?? []);

        return view('cse::guide.planner-subject', ['planner' => $planner, 'subject' => $entry, 'today' => today()->toDateString()]);
    }

    public function topics(): View
    {
        $list = Document::read('topic-list');
        abort_if($list === [], 404);

        return view('cse::guide.topics', ['list' => $list]);
    }

    public function topicSubject(string $subject): View
    {
        $list = Document::read('topic-list');
        $entry = collect($list['subjects'] ?? [])->firstWhere('id', $subject);
        abort_if($entry === null, 404);

        return view('cse::guide.topic-subject', ['list' => $list, 'subject' => $entry]);
    }

    public function prep(string $track): View
    {
        abort_unless(isset(self::PREP[$track]), 404);
        $prep = Document::read(self::PREP[$track]);
        abort_if($prep === [], 404);

        return view('cse::guide.prep-'.$track, ['prep' => $prep, 'track' => $track]);
    }

    public function notes(?string $note = null): View
    {
        $notes = Document::read('notes');
        abort_if($notes === [], 404);

        $current = $notes[$note ?? array_key_first($notes)] ?? null;
        abort_if($current === null, 404);

        return view('cse::guide.notes', ['notes' => $notes, 'note' => $current, 'pages' => collect($current['pages'] ?? [])->map(fn (array $page): array => $page + ['html' => $this->markdown($page['md'] ?? '')])->all()]);
    }

    public function materials(): View
    {
        return view('cse::guide.materials', [
            'folders' => Material::query()->orderBy('folder_name')->orderByDesc('added_on')->orderBy('title')->get()->groupBy('folder'),
        ]);
    }

    /**
     * A study file shown inside the site, with the other files of its folder
     * beside it.
     */
    public function materialView(Request $request, string $folder, string $file): View
    {
        $material = Material::query()->where('folder', $folder)->where('file_name', $file)->firstOrFail();
        Study::visited($request->user('cse'), $material->title, 'material');

        return view('cse::guide.material', [
            'material' => $material,
            'siblings' => Material::query()->where('folder', $folder)->orderBy('title')->get(),
        ]);
    }

    /**
     * A study file. Files live in storage/app/private/cse/materials, never
     * in public/, so they are only reachable through this route, and only
     * when they are on the list.
     */
    public function material(string $folder, string $file): StreamedResponse
    {
        $material = Material::query()->where('folder', $folder)->where('file_name', $file)->firstOrFail();
        abort_unless(Storage::disk('local')->exists($material->path()), 404);

        return Storage::disk('local')->response($material->path());
    }

    /**
     * Map a link of the original app to a page of this site, or null when
     * that page does not exist here.
     *
     * @param  array{label?: string, href?: string, kind?: string}  $link
     * @param  Collection<string, bool>  $lessons
     * @param  Collection<string, int>  $topics
     * @return array{label: string, url: string}|null
     */
    private function resolveLink(array $link, $lessons, $topics): ?array
    {
        $href = (string) ($link['href'] ?? '');
        $label = (string) ($link['label'] ?? '');

        if (preg_match('#^/learn/([^/]+)/([^/]+)(/practice)?$#', $href, $match) && $lessons->has("{$match[1]}/{$match[2]}")) {
            return ['label' => $label, 'url' => route('cse.learn.show', [$match[1], $match[2]])];
        }

        if (preg_match('#^/bank/qbank\?topic=([a-z0-9-]+)#', $href, $match) && $topics->has($match[1])) {
            return ['label' => $label, 'url' => route('cse.bank.practice', $match[1])];
        }

        if (preg_match('#^/topics/([a-z0-9-]+)$#', $href, $match)) {
            return ['label' => $label, 'url' => route('cse.topics.show', $match[1])];
        }

        return null;
    }

    private function markdown(string $text): string
    {
        return Str::markdown($text, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }
}
