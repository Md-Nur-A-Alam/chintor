<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CodeUpdater;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * "Update" button in the admin header: pulls the newest code from git and
 * then clears and rebuilds the caches, so a deploy is one click instead of
 * three terminal commands. Database migrations are never run from here;
 * the message says when some are waiting.
 */
class CacheController extends Controller
{
    public function __invoke(CodeUpdater $updater): RedirectResponse
    {
        $pull = $updater->pull();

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

        $status = $pull['ok']
            ? 'আপডেট হয়েছে — git: '.$pull['message'].' · ক্যাশ রিফ্রেশ হয়েছে।'
            : 'ক্যাশ রিফ্রেশ হয়েছে, কিন্তু নতুন কোড নামানো যায়নি: '.$pull['message'];

        if ($pendingMigrations) {
            $status .= ' ⚠ ডেটাবেসের নতুন মাইগ্রেশন বাকি আছে — টার্মিনালে php artisan migrate --force চালান।';
        }

        return back()->with('status', $status);
    }
}
