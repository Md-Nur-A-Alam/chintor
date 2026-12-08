<?php

namespace App\Http\Middleware;

use App\Services\CustomerSessions;
use App\Support\Localization;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveCustomer
{
    /**
     * Sign out a customer whose account was switched off by staff, or
     * locked for signing in on too many devices, on every device at once.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('customer')->user();

        if ($user !== null && (! $user->isCustomer() || ! $user->is_active || $user->devices_locked_at !== null)) {
            $sessions = app(CustomerSessions::class);
            $message = $user->devices_locked_at !== null ? $sessions->lockedMessage() : __('account.login.inactive');

            $sessions->end($request);

            return redirect(Localization::route('account.login'))->withErrors(['phone' => $message]);
        }

        return $next($request);
    }
}
