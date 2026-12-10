<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * "Refresh cache" button in the admin header: clears every cache and then
 * rebuilds it, so new code shows up after a deploy without anyone typing
 * artisan commands. It never touches git or the database; the message only
 * says when migrations are waiting.
 */
class CacheController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        try {
            Artisan::call('optimize:clear');
            Artisan::call('optimize');

            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }

            Artisan::call('migrate:status', ['--pending' => true]);
            $pendingMigrations = str_contains((string) Artisan::output(), 'Pending');
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['general' => 'ক্যাশ রিফ্রেশ করা যায়নি: '.$exception->getMessage()]);
        }

        $status = 'ক্যাশ রিফ্রেশ হয়েছে — নতুন কোড এখন চালু।';

        if ($pendingMigrations) {
            $status .= ' ⚠ ডেটাবেসের নতুন মাইগ্রেশন বাকি আছে — টার্মিনালে php artisan migrate --force চালান।';
        }

        return back()->with('status', $status);
    }
}
