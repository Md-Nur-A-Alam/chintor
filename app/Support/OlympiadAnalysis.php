<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * The BdMO question-analysis report (resources/docs/olympiad/bdmo-analysis.md,
 * Bangla, built from the question database) shown in the Math Olympiad guide.
 *
 * The Markdown is the source of truth: replace the file to update the page.
 * Headings get stable ids so the table of contents and outside links can
 * point to a section.
 */
class OlympiadAnalysis
{
    private const PATH = 'docs/olympiad/bdmo-analysis.md';

    /**
     * The report as HTML with its title, intro and section list.
     *
     * @return array{title: string, intro: string, html: string, toc: list<array{id: string, title: string}>}
     */
    public static function render(): array
    {
        $markdown = self::markdown();

        return Cache::remember('olympiad.analysis.'.md5($markdown), now()->addDay(), function () use ($markdown): array {
            preg_match('/^#\s+(.+)$/m', $markdown, $title);
            $body = preg_replace('/^#\s+.+$/m', '', $markdown, 1);
            [$intro, $sections] = array_pad(preg_split('/^(?=##\s)/m', (string) $body, 2), 2, '');

            $html = Str::markdown($sections, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
            $toc = [];

            $html = (string) preg_replace_callback('#<h([23])>(.*?)</h\1>#s', function (array $match) use (&$toc): string {
                $text = trim(strip_tags($match[2]));
                $id = 'section-'.(count($toc) + 1);

                if ($match[1] === '2') {
                    $toc[] = ['id' => $id, 'title' => $text];
                } else {
                    $id = 'section-'.count($toc).'-'.Str::slug(Str::limit($text, 40, '')).'-'.substr(md5($text), 0, 4);
                }

                return "<h{$match[1]} id=\"{$id}\">{$match[2]}</h{$match[1]}>";
            }, $html);

            // Wide tables scroll inside their own box on small screens.
            $html = str_replace(['<table>', '</table>'], ['<div class="table-scroll"><table>', '</table></div>'], $html);

            return [
                'title' => trim($title[1] ?? ''),
                // The intro's quoted notes are for maintainers (which script made the numbers).
                'intro' => Str::markdown(trim((string) preg_replace('/^>.*$/m', '', (string) $intro)), ['html_input' => 'strip']),
                'html' => $html,
                'toc' => $toc,
            ];
        });
    }

    /**
     * The bullet points of the report's first section ("সারকথা"), as HTML.
     *
     * @return list<string>
     */
    public static function summaryPoints(): array
    {
        if (! preg_match('/^##\s+.*?\n(.*?)(?=^##\s)/ms', self::markdown(), $section)) {
            return [];
        }

        preg_match_all('/^-\s+(.+)$/m', $section[1], $points);

        return array_map(
            fn (string $point): string => trim(Str::inlineMarkdown($point, ['html_input' => 'strip'])),
            $points[1],
        );
    }

    private static function markdown(): string
    {
        $path = resource_path(self::PATH);

        return is_file($path) ? (string) file_get_contents($path) : '';
    }
}
