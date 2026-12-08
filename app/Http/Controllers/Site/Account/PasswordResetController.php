<?php

namespace App\Http\Controllers\Site\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Localization;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * Forgotten password: a reset link by email. Only customer accounts are
 * looked up (never staff), and the reply is the same whether or not the
 * email is registered, so the form cannot be used to find accounts.
 * Customers without an email ask the hotline instead.
 */
class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('site.account.auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->merge(['email' => $request->string('email')->trim()->lower()->toString()]);
        $request->validate(['email' => ['required', 'email', 'max:255']]);

        Password::sendResetLink(['email' => $request->input('email'), 'type' => User::TypeCustomer]);

        return back()->with('status', __('account.password_reset.link_sent'));
    }

    public function edit(Request $request, string $token): View
    {
        return view('site.account.auth.reset-password', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->merge(['email' => $request->string('email')->trim()->lower()->toString()]);
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255', 'confirmed', PasswordRule::min(8)],
        ], attributes: ['password' => __('account.fields.password')]);

        $status = Password::reset(
            [...$request->only('email', 'password', 'password_confirmation', 'token'), 'type' => User::TypeCustomer],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors(['email' => __('account.password_reset.invalid')]);
        }

        return redirect(Localization::route('account.login'))->with('status', __('account.password_reset.done'));
    }
}
