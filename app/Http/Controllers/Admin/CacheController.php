<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * "Refresh cache" button in the admin header: after a deploy (git pull)
 * it clears and rebuilds the config, route and view caches, so nobody has
 * to run the artisan commands by hand on the server.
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
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['general' => 'ক্যাশ রিফ্রেশ করা যায়নি: '.$exception->getMessage()]);
        }

        return back()->with('status', 'ক্যাশ রিফ্রেশ হয়েছে — নতুন কোড এখন চালু।');
    }
}
