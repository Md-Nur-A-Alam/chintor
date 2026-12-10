<?php

namespace App\Http\Requests\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesImageInput;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateChatButtonSettingsRequest extends FormRequest
{
    use HandlesImageInput;

    public function authorize(): bool
    {
        return $this->user()?->can('marketing.settings') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $number = $this->string('number')->trim()->toString();

        $this->merge([
            'number' => $number === '' ? null : (PhoneNumber::normalizeBangladeshMobile($number) ?? $number),
            'enabled' => $this->boolean('enabled'),
            'book_message' => $this->boolean('book_message'),
            'glow' => $this->boolean('glow'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['boolean'],
            'number' => ['nullable', 'string', 'regex:/^\+\d{10,15}$/'],
            'message_bn' => ['nullable', 'string', 'max:300'],
            'message_en' => ['nullable', 'string', 'max:300'],
            'book_message' => ['boolean'],
            'size' => ['required', Rule::in(['sm', 'md', 'lg'])],
            'side' => ['required', Rule::in(['right', 'left'])],
            'shape' => ['required', Rule::in(['circle', 'square', 'rounded'])],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'glow' => ['boolean'],
            'devices' => ['required', Rule::in(['all', 'mobile', 'desktop'])],
            ...self::imageRules('icon'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'number.regex' => 'সঠিক WhatsApp নম্বর দিন (যেমন 01XXXXXXXXX বা +44...)।',
            'color.regex' => 'রং হেক্স কোডে দিন (যেমন #25D366)।',
        ];
    }
}
