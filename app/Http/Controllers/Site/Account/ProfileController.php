<?php

namespace App\Http\Controllers\Site\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Account\UpdateProfileRequest;
use App\Services\GoogleSignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request, GoogleSignIn $google): View
    {
        return view('site.account.profile', [
            'user' => $request->user('customer'),
            'googleEnabled' => $google->isConfigured(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user('customer');
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return back()->with('status', __('account.profile.saved'));
    }

    /**
     * Change the password, or set a first one for an account made with
     * Google (which has none, so no current password is asked).
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user('customer');

        $validated = $request->validateWithBag('password', [
            'current_password' => filled($user->password) ? ['required', 'string', 'current_password:customer'] : ['nullable'],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::min(8)],
        ], attributes: [
            'current_password' => __('account.fields.current_password'),
            'password' => __('account.fields.new_password'),
        ]);

        $user->forceFill(['password' => $validated['password']])->save();

        return back()->with('status', __('account.security.saved'));
    }
}
