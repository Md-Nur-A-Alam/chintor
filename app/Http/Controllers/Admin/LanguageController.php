<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AdminLanguage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LanguageController extends Controller
{
    /**
     * Remember the language the admin panel should be shown in (one year).
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $locale = $request->validate([
            'locale' => ['required', Rule::in(AdminLanguage::Locales)],
        ])['locale'];

        return back(fallback: route('admin.dashboard'))
            ->withCookie(cookie(AdminLanguage::Cookie, $locale, 60 * 24 * 365));
    }
}
