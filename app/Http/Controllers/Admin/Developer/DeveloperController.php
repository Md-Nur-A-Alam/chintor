<?php

namespace App\Http\Controllers\Admin\Developer;

use App\Http\Controllers\Controller;
use App\Support\LogReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;

/**
 * Developer hub: system facts at a glance, the developer guide and the
 * GitHub + Hostinger guide.
 */
class DeveloperController extends Controller
{
    public function index(): View
    {
        return view('admin.developer.index', [
            'system' => [
                'Laravel' => app()->version(),
                'PHP' => PHP_VERSION,
                'ডেটাবেস' => DB::connection()->getDriverName().' · '.DB::connection()->getDatabaseName(),
                'পরিবেশ (APP_ENV)' => app()->environment(),
                'ডিবাগ' => config('app.debug') ? 'চালু' : 'বন্ধ',
                'সময় অঞ্চল' => config('app.timezone'),
                'ক্যাশ / সেশন / কিউ' => config('cache.default').' / '.config('session.driver').' / '.config('queue.default'),
                'SQL write' => config('chintor.developer.allow_write_queries') ? 'অনুমোদিত' : 'বন্ধ',
            ],
            'recentErrorCount' => count(LogReader::latest(500, 'error')),
        ]);
    }

    public function guide(): View
    {
        $markdown = (string) file_get_contents(resource_path('docs/developer-guide.md'))
            .PHP_EOL.PHP_EOL.file_get_contents(resource_path('docs/project-structure.md'));

        return view('admin.developer.guide', [
            'html' => Str::markdown($markdown, ['html_input' => 'escape', 'allow_unsafe_links' => false]),
        ]);
    }

    /**
     * The GitHub branches and Hostinger deployment guide
     * (resources/docs/git-hostinger-guide.md). Headings get ids matching
     * GitHub's anchors, so the guide's own links work on both sites.
     */
    public function gitGuide(): View
    {
        $markdown = (string) file_get_contents(resource_path('docs/git-hostinger-guide.md'));

        $html = Str::markdown($markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'heading_permalink' => [
                'apply_id_to_heading' => true,
                'id_prefix' => '',
                'fragment_prefix' => '',
                'insert' => 'after',
                'symbol' => '#',
                'title' => 'এই অংশের লিংক',
                'html_class' => 'heading-anchor',
                'min_heading_level' => 2,
                'max_heading_level' => 3,
            ],
        ], [new HeadingPermalinkExtension]);

        return view('admin.developer.git-guide', [
            'html' => $html,
            'sections' => self::sectionsOf($html),
        ]);
    }

    /**
     * The guide's top-level sections (h2) as id and title pairs, for the
     * side table of contents.
     *
     * @return list<array{id: string, title: string}>
     */
    private static function sectionsOf(string $html): array
    {
        preg_match_all('/<h2 id="([^"]+)">(.*?)<\/h2>/su', $html, $matches, PREG_SET_ORDER);

        return collect($matches)
            ->map(fn (array $match): array => [
                'id' => $match[1],
                'title' => trim(html_entity_decode(strip_tags(preg_replace('/<a [^>]*class="heading-anchor"[^>]*>.*?<\/a>/su', '', $match[2])))),
            ])
            ->reject(fn (array $section): bool => $section['title'] === 'সূচিপত্র')
            ->values()
            ->all();
    }
}
