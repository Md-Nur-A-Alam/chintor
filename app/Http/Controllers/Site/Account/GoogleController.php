<?php

namespace App\Http\Controllers\Site\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GoogleSignIn;
use App\Support\Localization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Sign in / sign up with Google, and linking Google to an existing account.
 *
 * Accounts are matched only by their Google ID. A Google email that is
 * already used by another account is never merged into it automatically
 * (someone could have typed that email into their own profile); the owner
 * signs in with their password and links Google from the profile page.
 */
class GoogleController extends Controller
{
    private const SESSION_KEY = 'google_sign_in';

    public function redirect(Request $request, GoogleSignIn $google): RedirectResponse
    {
        $locale = Localization::isSupported($request->string('locale')->toString())
            ? $request->string('locale')->toString()
            : Localization::defaultLocale();

        abort_unless($google->isConfigured(), 404);

        $state = Str::random(40);

        $request->session()->put(self::SESSION_KEY, [
            'state' => $state,
            'locale' => $locale,
            'connect' => $request->boolean('connect') && Auth::guard('customer')->check(),
        ]);

        return redirect()->away($google->authorizationUrl($state));
    }

    public function callback(Request $request, GoogleSignIn $google): RedirectResponse
    {
        $flow = $request->session()->pull(self::SESSION_KEY);
        $locale = $flow['locale'] ?? Localization::defaultLocale();
        app()->setLocale($locale);

        if (! is_array($flow) || ! hash_equals($flow['state'], $request->string('state')->toString()) || blank($request->input('code'))) {
            return $this->failed();
        }

        try {
            $profile = $google->user($request->string('code')->toString());
        } catch (RuntimeException $exception) {
            Log::warning($exception->getMessage());

            return $this->failed();
        }

        $current = Auth::guard('customer')->user();

        if ($flow['connect'] && $current !== null) {
            return $this->connect($current, $profile);
        }

        $user = User::query()->where('google_id', $profile['id'])->first();

        if ($user === null) {
            if ($profile['email'] !== null && User::query()->where('email', $profile['email'])->exists()) {
                return redirect(Localization::route('account.login'))->withErrors(['login' => __('account.google.email_in_use')]);
            }

            $user = User::create([
                'name' => $profile['name'],
                'email' => $profile['email'],
                'google_id' => $profile['id'],
                'type' => User::TypeCustomer,
                'is_active' => true,
            ]);
            $user->forceFill(['email_verified_at' => $profile['email_verified'] ? now() : null])->save();
        }

        if (! $user->isCustomer() || ! $user->is_active) {
            return redirect(Localization::route('account.login'))->withErrors(['login' => __('account.login.inactive')]);
        }

        Auth::guard('customer')->login($user, remember: true);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        // A new Google account has no phone yet: send it to finish the profile.
        return blank($user->phone)
            ? redirect(Localization::route('account.profile.edit'))->with('status', __('account.google.add_phone'))
            : redirect()->intended(Localization::route('account.dashboard'));
    }

    public function disconnect(Request $request): RedirectResponse
    {
        $user = $request->user('customer');

        // Without a password the account would have no way to sign in.
        if (blank($user->password)) {
            return back()->withErrors(['google' => __('account.google.set_password_first')]);
        }

        $user->forceFill(['google_id' => null])->save();

        return back()->with('status', __('account.google.disconnected'));
    }

    /**
     * @param  array{id: string, email: ?string, email_verified: bool, name: string}  $profile
     */
    private function connect(User $user, array $profile): RedirectResponse
    {
        $profileUrl = Localization::route('account.profile.edit');

        if (User::query()->where('google_id', $profile['id'])->whereKeyNot($user->getKey())->exists()) {
            return redirect($profileUrl)->withErrors(['google' => __('account.google.linked_elsewhere')]);
        }

        $user->google_id = $profile['id'];

        if (blank($user->email) && $profile['email'] !== null && ! User::query()->where('email', $profile['email'])->exists()) {
            $user->email = $profile['email'];
            $user->email_verified_at = $profile['email_verified'] ? now() : null;
        }

        $user->save();

        return redirect($profileUrl)->with('status', __('account.google.connected'));
    }

    private function failed(): RedirectResponse
    {
        return redirect(Localization::route('account.login'))->withErrors(['login' => __('account.google.failed')]);
    }
}
