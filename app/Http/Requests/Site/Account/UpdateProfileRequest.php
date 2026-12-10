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
            'alt_phone' => PhoneNumber::normalize($this->string('alt_phone')->toString()),
            'email' => $this->string('email')->trim()->lower()->toString() ?: null,
        ]);
    }

    /**
     * The phone number is the sign-in, so it is never changed here.
     * Email is only a contact detail (it does not sign in).
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $userId = $this->user('customer')->getKey();

        return [
            'name' => ['required', 'string', 'max:100'],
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
        return collect(['name', 'alt_phone', 'email', 'date_of_birth', 'class_level', 'school_name', 'district', 'upazila', 'address', 'avatar'])
            ->mapWithKeys(fn (string $field): array => [$field => __("account.fields.{$field}")])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => __('account.profile.email_taken'),
        ];
    }
}
