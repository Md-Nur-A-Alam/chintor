<?php

namespace App\Http\Controllers\Site\Account;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user('customer');

        return view('site.account.dashboard', [
            'user' => $user,
            'recentOrders' => $user->orders()->with('items')->latest()->limit(3)->get(),
            'orderCount' => $user->orders()->count(),
            'openOrderCount' => $user->orders()->whereNotIn('status', [OrderStatus::Delivered, OrderStatus::Cancelled, OrderStatus::Returned])->count(),
            'ebookCount' => $user->ebookLibrary()->count(),
            'recentAttempts' => $user->examAttempts()->with('exam')->whereNotNull('submitted_at')->latest()->limit(3)->get(),
            'attemptCount' => $user->examAttempts()->whereNotNull('submitted_at')->count(),
        ]);
    }
}
