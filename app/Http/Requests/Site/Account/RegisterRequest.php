<?php

namespace App\Http\Requests\Site\Account;

use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Sign-up asks only for what is essential: name, phone and password.
 * Everything else is filled in later from the profile page.
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->string('name')->squish()->toString(),
            'phone' => PhoneNumber::normalize($this->string('phone')->toString()),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^\+8801[3-9]\d{8}$/', Rule::unique('users', 'phone')],
            'password' => ['required', 'string', 'max:255', Password::min(8)],
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('account.fields.name'),
            'phone' => __('account.fields.phone'),
            'password' => __('account.fields.password'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => __('validation.custom.phone.bangladeshi'),
            'phone.unique' => __('account.register.phone_taken'),
        ];
    }
}
