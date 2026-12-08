<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Limits each customer account to a few devices so one purchase (e-books
 * especially) is not shared around. A device is a browser holding our
 * device cookie. Signing in on one device more than the limit locks the
 * account on every device; staff unlock it after the customer calls.
 */
class CustomerDevices
{
    public const COOKIE = 'chintor_device';

    private const COOKIE_MINUTES = 60 * 24 * 365 * 5;

    public static function limit(): int
    {
        return (int) config('chintor.customers.max_devices', 3);
    }

    /**
     * Let this browser use the account, registering it as a device when
     * new. Returns false when the account is (or has just become) locked.
     */
    public function admit(User $user, Request $request): bool
    {
        if ($user->devices_locked_at !== null) {
            return false;
        }

        $token = (string) $request->cookie(self::COOKIE);
        $device = $token === '' ? null : $user->devices()->where('token_hash', hash('sha256', $token))->first();

        if ($device !== null) {
            if ($device->last_used_at === null || $device->last_used_at->lt(now()->subMinutes(10))) {
                $device->forceFill(['last_used_at' => now(), 'ip_address' => $request->ip()])->save();
            }

            return true;
        }

        if ($user->devices()->count() >= self::limit()) {
            $user->forceFill(['devices_locked_at' => now()])->save();

            return false;
        }

        // One browser keeps one token, even when several accounts use it.
        if ($token === '') {
            $token = Str::random(48);
        }

        $user->devices()->create([
            'token_hash' => hash('sha256', $token),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
            'ip_address' => $request->ip(),
            'last_used_at' => now(),
        ]);

        Cookie::queue(self::COOKIE, $token, self::COOKIE_MINUTES);

        return true;
    }

    /**
     * Staff unlock after the customer calls: the device list starts afresh.
     */
    public function unlock(User $user): void
    {
        $user->devices()->delete();
        $user->forceFill(['devices_locked_at' => null])->save();
    }
}
