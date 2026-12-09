<?php

namespace App\Http\Middleware;

use App\Support\AdminTranslator;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class AdminLanguage
{
    public const Cookie = 'admin_locale';

    /**
     * Languages the admin panel can be shown in.
     *
     * @var list<string>
     */
    public const Locales = ['bn', 'en'];

    /**
     * Show the panel in the language chosen with the switcher (a cookie, so
     * it survives sign-out). English is produced by translating the rendered
     * Bangla page, see AdminTranslator.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (self::current($request) !== 'en') {
            return $next($request);
        }

        App::setLocale('en');
        Carbon::setLocale('en');

        $response = $next($request);

        $isHtml = str_contains((string) $response->headers->get('Content-Type'), 'text/html');

        if ($isHtml && ! $response->isRedirection() && is_string($response->getContent())) {
            $response->setContent(AdminTranslator::translate($response->getContent()));
        }

        return $response;
    }

    public static function current(?Request $request = null): string
    {
        $locale = ($request ?? request())->cookie(self::Cookie);

        return in_array($locale, self::Locales, true) ? $locale : 'bn';
    }
}
