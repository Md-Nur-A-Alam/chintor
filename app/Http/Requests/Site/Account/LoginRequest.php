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
 * Customer sign-in with a phone number or an email address, plus password.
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
            'login' => ['required', 'string', 'max:255'],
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
            'login' => __('account.fields.login'),
            'password' => __('account.fields.password'),
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $identifier = $this->identifier();

        $credentials = [
            ...$identifier ?? [],
            'password' => $this->string('password')->toString(),
            'type' => User::TypeCustomer,
            'is_active' => true,
        ];

        if ($identifier === null || ! Auth::guard('customer')->attempt($credentials, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'login' => __('account.login.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * "name@example.com" signs in by email; anything else is read as a
     * Bangladeshi mobile number in any common format.
     *
     * @return array{email: string}|array{phone: string}|null
     */
    private function identifier(): ?array
    {
        $login = $this->string('login')->trim()->toString();

        if (str_contains($login, '@')) {
            return ['email' => mb_strtolower($login)];
        }

        $phone = PhoneNumber::normalizeBangladeshMobile($login);

        return $phone === null ? null : ['phone' => $phone];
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
            'login' => __('account.login.throttled', ['seconds' => RateLimiter::availableIn($this->throttleKey())]),
        ]);
    }

    private function throttleKey(): string
    {
        $identifier = $this->identifier();

        return 'customer-login|'.($identifier !== null ? implode('', $identifier) : $this->string('login')->lower()->toString()).'|'.$this->ip();
    }
}
