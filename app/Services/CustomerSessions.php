<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * What happens every time a customer signs in (or signs up): the
 * device check, then orders placed earlier with the same
 * phone number move into the account.
 */
class CustomerSessions
{
    public function __construct(
        private readonly CustomerDevices $devices,
        private readonly SiteSettings $settings,
    ) {}

    /**
     * Call right after the customer guard has signed the user in. Returns
     * false (and signs out again) when the device limit locks the account.
     */
    public function begin(User $user, Request $request): bool
    {
        if (! $this->devices->admit($user, $request)) {
            $this->end($request);

            return false;
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        $linked = $user->linkGuestActivityByPhone();

        if ($linked > 0) {
            $request->session()->flash('linked_orders', $linked);
        }

        return true;
    }

    public function end(Request $request): void
    {
        Auth::guard('customer')->logout();

        $request->session()->regenerate();
        $request->session()->regenerateToken();
    }

    /**
     * Shown when the account is locked: whom to call to get it back.
     */
    public function lockedMessage(): string
    {
        $hotline = $this->settings->contact()['hotline'];

        return __('account.devices.locked', ['limit' => CustomerDevices::limit()])
            .($hotline ? ' '.__('account.devices.call', ['hotline' => $hotline]) : '');
    }
}
