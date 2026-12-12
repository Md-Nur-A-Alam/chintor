<?php

namespace Cse\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Sign in and out of CSE Pathway.
 */
class AuthController
{
    public function create(): View|RedirectResponse
    {
        return auth('cse')->check() ? redirect()->route('cse.dashboard') : view('cse::auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! auth('cse')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('cse::ui.auth.failed')]);
        }

        $request->session()->regenerate();

        return redirect()->to($request->session()->pull('cse.intended', route('cse.dashboard')));
    }

    public function destroy(Request $request): RedirectResponse
    {
        auth('cse')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('cse.login');
    }
}
