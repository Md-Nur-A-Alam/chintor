<?php

namespace App\Http\Requests\Site\Account;

use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Sign-in on the website: mobile number and password (the phone is the
 * account, and every customer account is a reachable lead). Staff use the
 * same form and land in the admin panel.
 */
class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'phone' => __('account.fields.phone'),
            'password' => __('account.fields.password'),
        ];
    }

    /**
     * One sign-in form for everyone: staff credentials open the admin
     * panel (with the staff member's own permissions), customer
     * credentials open the customer account. Returns the guard used.
     *
     * @throws ValidationException
     */
    public function authenticate(): string
    {
        $this->ensureIsNotRateLimited();

        $phone = PhoneNumber::normalizeBangladeshMobile($this->string('phone')->toString());
        $credentials = ['phone' => $phone, 'password' => $this->string('password')->toString(), 'is_active' => true];

        $guard = match (true) {
            $phone === null => null,
            Auth::guard('web')->attempt([...$credentials, 'type' => User::TypeStaff], $this->boolean('remember')) => 'web',
            Auth::guard('customer')->attempt([...$credentials, 'type' => User::TypeCustomer], $this->boolean('remember')) => 'customer',
            default => null,
        };

        if ($guard === null) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'phone' => __('account.login.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        return $guard;
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        throw ValidationException::withMessages([
            'phone' => __('account.login.throttled', ['seconds' => RateLimiter::availableIn($this->throttleKey())]),
        ]);
    }

    private function throttleKey(): string
    {
        $phone = PhoneNumber::normalizeBangladeshMobile($this->string('phone')->toString())
            ?? $this->string('phone')->lower()->toString();

        return 'customer-login|'.$phone.'|'.$this->ip();
    }
}
