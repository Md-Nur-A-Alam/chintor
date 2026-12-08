<?php

namespace App\Http\Controllers\Site\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Account\UpdateProfileRequest;
use App\Services\CustomerDevices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user('customer');
        $token = (string) $request->cookie(CustomerDevices::COOKIE);

        return view('site.account.profile', [
            'user' => $user,
            'devices' => $user->devices()->oldest()->get(),
            'currentDeviceId' => $token === '' ? null : $user->devices()->where('token_hash', hash('sha256', $token))->value('id'),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user('customer');
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $phoneChanged = $user->isDirty('phone');
        $user->save();

        // A newly added phone brings in the orders placed with it.
        $linked = $phoneChanged ? $user->linkGuestActivityByPhone() : 0;

        return back()->with('status', __('account.profile.saved'))->with('linked_orders', $linked ?: null);
    }

    /**
     * Change the password (the current one is asked when the account has one).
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
