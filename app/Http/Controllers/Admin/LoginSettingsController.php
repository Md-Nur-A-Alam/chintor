<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\GoogleSignIn;
use App\Services\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Customer login settings: the Google OAuth client for "Sign in with
 * Google". Phone/email + password sign-in needs no setup.
 */
class LoginSettingsController extends Controller
{
    public function edit(SiteSettings $settings, GoogleSignIn $google): View
    {
        $secret = $settings->googleLoginSecrets()['client_secret'];

        return view('admin.settings.login', [
            'google' => $settings->googleLogin(),
            'savedSecret' => filled($secret) ? '••••'.substr($secret, -4) : null,
            'enabled' => $google->isConfigured(),
            'redirectUri' => $google->redirectUri(),
        ]);
    }

    public function update(Request $request, SiteSettings $settings): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'string', 'max:255', 'regex:/^[\w.-]+\.apps\.googleusercontent\.com$/'],
            'client_secret' => ['nullable', 'string', 'max:255'],
            'clear_secret' => ['nullable', 'boolean'],
        ], [
            'client_id.regex' => 'Client ID দেখতে এমন হয়: 1234…-abc.apps.googleusercontent.com',
        ]);

        $settings->updateGoogleLogin(
            $validated['client_id'] ?? null,
            $validated['client_secret'] ?? null,
            (bool) ($validated['clear_secret'] ?? false),
            $request->user()->id,
        );

        return back()->with('status', 'লগইন সেটিংস সেভ হয়েছে।');
    }
}
