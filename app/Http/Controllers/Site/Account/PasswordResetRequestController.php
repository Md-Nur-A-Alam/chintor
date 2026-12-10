<?php

namespace App\Http\Controllers\Site\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StaffNotifier;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * "Forgot password" on the shared sign-in page. There is no self-service
 * reset (no email or SMS yet): the request only notifies the people who can
 * set a new password (admins and developers for staff, order staff for
 * customers), who then pass it on by phone.
 */
class PasswordResetRequestController extends Controller
{
    /**
     * Minutes before the same account can raise another request.
     */
    private const RepeatMinutes = 10;

    /**
     * The answer is identical whether or not the number has an account, so
     * the page cannot be used to find out who is registered or who works here.
     */
    public function store(Request $request, StaffNotifier $notifier): RedirectResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:20']], [], ['phone' => __('account.fields.phone')]);

        $phone = PhoneNumber::normalizeBangladeshMobile($data['phone']);

        $account = $phone === null ? null : User::query()->where('is_active', true)->where('phone', $phone)->first();

        if ($account !== null && Cache::add("password-reset-request:{$account->id}", true, now()->addMinutes(self::RepeatMinutes))) {
            $notifier->passwordResetRequested($account);
        }

        return back()->with('status', __('account.password_reset.request_sent'));
    }
}
