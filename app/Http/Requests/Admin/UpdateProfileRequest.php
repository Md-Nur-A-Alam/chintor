<?php

namespace App\Http\Requests\Admin;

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
            'email' => $this->string('email')->trim()->lower()->toString() ?: null,
        ]);
    }

    /**
     * Staff edit their own details here. The phone number (the sign-in),
     * roles, office ID and designation are managed by an admin.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->getKey())],
            'date_of_birth' => ['nullable', 'date', 'before:today', 'after:1940-01-01'],
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'নাম',
            'email' => 'ইমেইল',
            'date_of_birth' => 'জন্মতারিখ',
            'avatar' => 'প্রোফাইল ছবি',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['email.unique' => 'এই ইমেইল দিয়ে আরেকটি অ্যাকাউন্ট আছে।'];
    }
}
