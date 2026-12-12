<?php

namespace Cse\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps every CSE Pathway page behind CSE Pathway's own sign-in. A visitor
 * who is not signed in goes to /cse/login, never to Chintor's login.
 */
class Authenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth('cse')->check()) {
            if ($request->isMethod('GET')) {
                $request->session()->put('cse.intended', $request->fullUrl());
            }

            return redirect()->route('cse.login');
        }

        return $next($request);
    }
}
