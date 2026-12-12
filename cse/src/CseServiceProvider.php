<?php

namespace Cse;

use Cse\Console\CreateAdminCommand;
use Cse\Console\ImportBankCommand;
use Cse\Console\ImportCommand;
use Cse\Console\ImportLearnCommand;
use Cse\Models\Event;
use Cse\Models\Job;
use Cse\Support\Study;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * CSE Pathway: a separate website served at chintor.com/cse, kept apart
 * from Chintor in every way.
 *
 * - Code, views, routes, translations, migrations, assets and tests
 *   all live in this cse/ folder; nothing in Chintor links to it.
 * - Error pages under /cse are its own, not Chintor's.
 * - Everything sits behind its own sign-in (guard "cse", table cse_admins).
 * - It has its own MySQL database (the "cse" connection, CSE_DB_* in .env),
 *   which holds all of its data, and its own admin login.
 *
 * Wiring into the host app, to undo if the site is ever moved out:
 * bootstrap/providers.php (this provider), composer.json autoload ("Cse\\"),
 * vite.config.js (cse/resources entries), phpunit.xml (CSE_DB_* and the
 * cse/tests suite), tests/Pest.php and .env (CSE_DB_*).
 */
class CseServiceProvider extends ServiceProvider
{
    /**
     * The URL prefix: chintor.com/{PREFIX}.
     */
    public const PREFIX = 'cse';

    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/config/database.php', 'database.connections.cse');
        $this->mergeConfigFrom(dirname(__DIR__).'/config/auth-guard.php', 'auth.guards.cse');
        $this->mergeConfigFrom(dirname(__DIR__).'/config/auth-provider.php', 'auth.providers.cse_admins');
    }

    public function boot(): void
    {
        $base = dirname(__DIR__);

        $this->loadRoutesFrom("{$base}/routes/web.php");
        $this->loadViewsFrom("{$base}/resources/views", 'cse');
        $this->loadTranslationsFrom("{$base}/resources/lang", 'cse');
        $this->loadMigrationsFrom("{$base}/database/migrations");

        View::composer('cse::components.layout', function ($view): void {
            $admin = auth('cse')->user();

            $view->with('header', $admin ? Study::header($admin) + ['deadline' => self::nextDate()] : null);
        });

        $this->callAfterResolving(ExceptionHandler::class, function (ExceptionHandler $handler): void {
            $handler->renderable(function (HttpExceptionInterface $exception, Request $request) {
                if (! $request->is(self::PREFIX, self::PREFIX.'/*') || $request->expectsJson()) {
                    return null;
                }

                return response()->view('cse::errors.http', ['status' => $exception->getStatusCode()], $exception->getStatusCode(), $exception->getHeaders());
            });
        });

        if ($this->app->runningInConsole()) {
            $this->commands([ImportCommand::class, ImportBankCommand::class, ImportLearnCommand::class, CreateAdminCommand::class]);
        }
    }

    /**
     * The nearest job deadline or own date, for the header chip.
     *
     * @return array{who: string, what: string, date: Carbon, url: string}|null
     */
    private static function nextDate(): ?array
    {
        $job = Job::query()->whereDate('deadline', '>=', today()->toDateString())->orderBy('deadline')->first(['university', 'title', 'deadline']);
        $event = Event::query()->whereDate('date', '>=', today()->toDateString())->orderBy('date')->first(['university', 'title', 'date']);

        if ($event && (! $job || $event->date->lt($job->deadline))) {
            return ['who' => $event->university ?: $event->title, 'what' => $event->title, 'date' => $event->date, 'url' => route('cse.panel.events')];
        }

        return $job ? ['who' => $job->university, 'what' => $job->title, 'date' => $job->deadline, 'url' => route('cse.jobs')] : null;
    }
}
