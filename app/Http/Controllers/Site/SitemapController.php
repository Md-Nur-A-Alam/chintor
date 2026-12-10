<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Course;
use App\Models\Page;
use App\Models\Program;
use App\Services\SiteFeatures;
use App\Support\Localization;
use App\Support\OlympiadConcepts;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * /sitemap.xml and /robots.txt, generated from what is published, with the
 * Bangla and English version of every page (cached for an hour).
 */
class SitemapController extends Controller
{
    public function sitemap(SiteFeatures $features): Response
    {
        $xml = Cache::remember('sitemap.xml', 3600, fn (): string => $this->build($features));

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *', 'Disallow: /admin', 'Disallow: /account', 'Disallow: /*/account', 'Disallow: /orders/', 'Disallow: /*/orders/', '', 'Sitemap: '.url('/sitemap.xml'), ''];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    private function build(SiteFeatures $features): string
    {
        $pages = [['home', [], null]];

        foreach (['olympiad.index', 'olympiad.analysis', 'olympiad.questions', 'olympiad.topic-map', 'olympiad.path', 'olympiad.report', 'olympiad.roadmap'] as $name) {
            $pages[] = [$name, [], null];
        }

        foreach (array_keys(OlympiadConcepts::CONCEPTS) as $concept) {
            $pages[] = ['olympiad.topics.show', ['concept' => $concept], null];
        }

        if ($features->enabled('courses')) {
            $pages[] = ['programs.index', [], null];
            $pages[] = ['courses.index', [], null];
            Program::query()->get()->filter->isPublished()->each(function (Program $program) use (&$pages): void {
                $pages[] = ['programs.show', ['program' => $program], $program->updated_at];
            });
            Course::query()->with('program')->get()->filter(fn (Course $course): bool => $course->isPublished() && $course->program->isPublished())->each(function (Course $course) use (&$pages): void {
                $pages[] = ['courses.show', ['course' => $course], $course->updated_at];
            });
        }

        if ($features->enabled('books')) {
            $pages[] = ['books.index', [], null];
            Book::query()->get()->filter->isPublished()->each(function (Book $book) use (&$pages): void {
                $pages[] = ['books.show', ['book' => $book], $book->updated_at];
            });
        }

        if ($features->enabled('videos')) {
            $pages[] = ['learn.index', [], null];
        }

        if ($features->enabled('arena')) {
            $pages[] = ['arena.index', [], null];
        }

        Page::query()->get()->filter->isPublished()->each(function (Page $page) use (&$pages): void {
            $pages[] = ['pages.show', ['page' => $page], $page->updated_at];
        });

        $locales = array_keys(Localization::supportedLocales());
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";

        foreach ($pages as [$name, $parameters, $modified]) {
            foreach ($locales as $locale) {
                $xml .= '  <url><loc>'.e(Localization::route($name, $parameters, $locale)).'</loc>';

                foreach ($locales as $alternate) {
                    $xml .= '<xhtml:link rel="alternate" hreflang="'.e(Localization::supportedLocales()[$alternate]['hreflang']).'" href="'.e(Localization::route($name, $parameters, $alternate)).'"/>';
                }

                $xml .= $modified ? '<lastmod>'.$modified->toAtomString().'</lastmod>' : '';
                $xml .= "</url>\n";
            }
        }

        return $xml.'</urlset>'."\n";
    }
}
