<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StaffNotifier;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * "Forgot password" for staff: there is no self-service reset. The request
 * only notifies the admins / developers, who set a new password from
 * Developer tools → Staff and tell the person.
 */
class PasswordResetRequestController extends Controller
{
    /**
     * Minutes before the same staff member can raise another request.
     */
    private const RepeatMinutes = 10;

    public function create(): View
    {
        return view('admin.auth.forgot-password');
    }

    /**
     * The answer is identical whether or not the number belongs to staff,
     * so the page cannot be used to find out who works here.
     */
    public function store(Request $request, StaffNotifier $notifier): RedirectResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:20']], [], ['phone' => 'ফোন নম্বর']);

        $phone = PhoneNumber::normalizeBangladeshMobile($data['phone']);

        $staff = $phone === null ? null : User::query()
            ->where('type', User::TypeStaff)
            ->where('is_active', true)
            ->where('phone', $phone)
            ->first();

        if ($staff !== null && Cache::add("staff-password-reset-request:{$staff->id}", true, now()->addMinutes(self::RepeatMinutes))) {
            $notifier->passwordResetRequested($staff);
        }

        return back()->with('status', 'অনুরোধ পাঠানো হয়েছে। অ্যাডমিন শিগগিরই নতুন পাসওয়ার্ড দিয়ে আপনার সাথে যোগাযোগ করবেন।');
    }
}
