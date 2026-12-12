<?php

namespace Cse\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CSE Pathway's own language choice (English by default, Bangla on
 * request), kept in the session under its own key so it never touches
 * Chintor's language.
 */
class SetLocale
{
    public const LOCALES = ['en', 'bn'];

    public const SESSION_KEY = 'cse.locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get(self::SESSION_KEY);

        app()->setLocale(in_array($locale, self::LOCALES, true) ? $locale : 'en');

        return $next($request);
    }
}
