<?php

namespace App\Http\Controllers\Site\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Account\LoginRequest;
use App\Services\CustomerSessions;
use App\Support\Localization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('site.account.auth.login');
    }

    /**
     * No self-service reset yet (it will come with SMS OTP): the page
     * tells the customer to call, and staff set a temporary password.
     */
    public function forgotPassword(): View
    {
        return view('site.account.auth.forgot-password');
    }

    public function store(LoginRequest $request, CustomerSessions $sessions): RedirectResponse
    {
        if ($request->authenticate() === 'web') {
            $request->session()->regenerate();
            $request->user()->forceFill(['last_login_at' => now()])->save();

            // A customer page someone wanted before signing in is no place for staff.
            $request->session()->forget('url.intended');

            return redirect()->route('admin.dashboard');
        }

        if (! $sessions->begin(Auth::guard('customer')->user(), $request)) {
            return back()->onlyInput('phone')->withErrors(['phone' => $sessions->lockedMessage()]);
        }

        return redirect()->intended(Localization::route('account.dashboard'));
    }

    /**
     * Signs out only the customer; a staff session in the same browser stays.
     */
    public function destroy(Request $request, CustomerSessions $sessions): RedirectResponse
    {
        $sessions->end($request);

        return redirect(Localization::route('home'));
    }
}
