<?php

namespace App\Http\Requests\Site\Account;

use App\Support\Districts;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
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
            'alt_phone' => PhoneNumber::normalize($this->string('alt_phone')->toString()),
            'email' => $this->string('email')->trim()->lower()->toString() ?: null,
        ]);
    }

    /**
     * Phone stays required: it is the sign-in and how orders are confirmed.
     * Email is only a contact detail (it does not sign in).
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $userId = $this->user('customer')->getKey();

        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^\+8801[3-9]\d{8}$/', Rule::unique('users', 'phone')->ignore($userId)],
            'alt_phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'date_of_birth' => ['nullable', 'date', 'before:today', 'after:1940-01-01'],
            'class_level' => ['nullable', 'integer', 'between:1,12'],
            'school_name' => ['nullable', 'string', 'max:150'],
            'district' => ['nullable', Rule::in(Districts::keys())],
            'upazila' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect(['name', 'phone', 'alt_phone', 'email', 'date_of_birth', 'class_level', 'school_name', 'district', 'upazila', 'address', 'avatar'])
            ->mapWithKeys(fn (string $field): array => [$field => __("account.fields.{$field}")])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => __('validation.custom.phone.bangladeshi'),
            'phone.unique' => __('account.profile.phone_taken'),
            'email.unique' => __('account.profile.email_taken'),
        ];
    }
}
