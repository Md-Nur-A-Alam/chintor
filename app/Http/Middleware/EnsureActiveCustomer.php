<?php

namespace App\Http\Middleware;

use App\Support\Localization;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveCustomer
{
    /**
     * Sign out a customer whose account was switched off by staff while
     * they still had an open session.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('customer')->user();

        if ($user !== null && (! $user->isCustomer() || ! $user->is_active)) {
            Auth::guard('customer')->logout();

            $request->session()->regenerateToken();

            return redirect(Localization::route('account.login'))->withErrors([
                'login' => __('account.login.inactive'),
            ]);
        }

        return $next($request);
    }
}
