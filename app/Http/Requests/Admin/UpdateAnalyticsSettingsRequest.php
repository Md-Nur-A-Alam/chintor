<?php

namespace App\Http\Requests\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesImageInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAnalyticsSettingsRequest extends FormRequest
{
    use HandlesImageInput;

    public function authorize(): bool
    {
        return $this->user()?->can('marketing.settings') ?? false;
    }

    /**
     * The Search Console token may be pasted as the whole <meta> tag; only
     * its content value is kept.
     */
    protected function prepareForValidation(): void
    {
        $token = $this->string('search_console_token')->trim()->toString();

        if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $token, $matches) === 1) {
            $token = $matches[1];
        }

        $id = strtoupper($this->string('measurement_id')->trim()->toString());

        $this->merge([
            'measurement_id' => $id === '' ? null : $id,
            'search_console_token' => $token === '' ? null : $token,
            'enabled' => $this->boolean('enabled'),
            'skip_staff' => $this->boolean('skip_staff'),
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['boolean'],
            'skip_staff' => ['boolean'],
            'measurement_id' => [Rule::requiredIf($this->boolean('enabled')), 'nullable', 'regex:/^G-[A-Z0-9]{6,14}$/'],
            'search_console_token' => ['nullable', 'regex:/^[A-Za-z0-9_-]{20,100}$/'],
            'share_description_bn' => ['nullable', 'string', 'max:300'],
            'share_description_en' => ['nullable', 'string', 'max:300'],
            ...self::imageRules('share_image'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'measurement_id.regex' => 'Measurement ID “G-” দিয়ে শুরু হবে (যেমন G-ABCDE12345)। “UA-” দিয়ে শুরুরটা পুরনো, চলবে না।',
            'measurement_id.required' => 'ট্র্যাকিং চালু করতে Measurement ID দিন।',
            'search_console_token.regex' => 'Search Console-এর কোডটি ঠিক নয়। শুধু content="…"-এর ভেতরের অংশ (বা পুরো meta ট্যাগ) দিন।',
        ];
    }
}
