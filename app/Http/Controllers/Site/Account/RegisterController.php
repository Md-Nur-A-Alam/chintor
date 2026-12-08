<?php

namespace App\Http\Controllers\Site\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\Account\RegisterRequest;
use App\Models\User;
use App\Services\CustomerSessions;
use App\Support\Localization;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('site.account.auth.register');
    }

    public function store(RegisterRequest $request, CustomerSessions $sessions): RedirectResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'phone' => $request->validated('phone'),
            'password' => $request->validated('password'),
            'type' => User::TypeCustomer,
            'is_active' => true,
        ]);

        event(new Registered($user));

        Auth::guard('customer')->login($user, remember: true);
        $sessions->begin($user, $request);

        return redirect()->intended(Localization::route('account.dashboard'))
            ->with('status', __('account.register.welcome', ['name' => $user->firstName()]));
    }
}
