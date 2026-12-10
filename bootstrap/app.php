<?php

use App\Http\Middleware\EnsureActiveCustomer;
use App\Http\Middleware\EnsureActiveStaff;
use App\Http\Middleware\EnsureFeatureEnabled;
use App\Http\Middleware\SetLocale;
use App\Support\Localization;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'locale' => SetLocale::class,
            'staff' => EnsureActiveStaff::class,
            'customer' => EnsureActiveCustomer::class,
            'feature' => EnsureFeatureEnabled::class,
        ]);

        // Staff and customers sign in on the same website login page, in
        // the language of the page they came from (the admin panel is Bangla).
        $middleware->redirectGuestsTo(fn (Request $request) => Localization::route('account.login', locale: $request->is('admin', 'admin/*') ? 'bn' : Localization::localeOfPath($request->path())));
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('admin', 'admin/*')
            ? route('admin.dashboard')
            : Localization::route('account.dashboard', locale: Localization::localeOfPath($request->path())));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
