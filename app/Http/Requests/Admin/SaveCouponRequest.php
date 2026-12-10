<?php

namespace App\Http\Requests\Admin;

use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCouponRequest extends FormRequest
{
    private const CONDITIONS = ['use_cap', 'use_min_order', 'use_start', 'use_end', 'use_max_uses', 'use_per_phone', 'only_selected_books', 'not_with_sale_price', 'is_active'];

    public function authorize(): bool
    {
        return $this->user()?->can('coupons.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $flags = [];
        foreach (self::CONDITIONS as $flag) {
            $flags[$flag] = $this->boolean($flag);
        }

        $this->merge([...$flags, 'code' => Coupon::normalizeCode($this->string('code')->toString())]);
    }

    /**
     * A condition's value is only checked (and kept) when its checkbox is ticked.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $coupon = $this->route('coupon');
        $isPercent = $this->input('type') === Coupon::Percent;

        return [
            'code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($coupon)],
            'note' => ['nullable', 'string', 'max:200'],
            'type' => ['required', Rule::in([Coupon::Fixed, Coupon::Percent])],
            'value' => ['required', 'integer', 'min:1', $isPercent ? 'max:100' : 'max:100000'],
            'max_discount' => [Rule::requiredIf($this->boolean('use_cap') && $isPercent), 'nullable', 'integer', 'min:1'],
            'min_order_amount' => [Rule::requiredIf($this->boolean('use_min_order')), 'nullable', 'integer', 'min:1'],
            'starts_at' => [Rule::requiredIf($this->boolean('use_start')), 'nullable', 'date'],
            'ends_at' => [Rule::requiredIf($this->boolean('use_end')), 'nullable', 'date', $this->boolean('use_start') ? 'after:starts_at' : 'after:now'],
            'max_uses' => [Rule::requiredIf($this->boolean('use_max_uses')), 'nullable', 'integer', 'min:1'],
            'max_uses_per_phone' => [Rule::requiredIf($this->boolean('use_per_phone')), 'nullable', 'integer', 'min:1'],
            'book_ids' => [Rule::requiredIf($this->boolean('only_selected_books')), 'nullable', 'array'],
            'book_ids.*' => ['integer', 'exists:books,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'কোডে শুধু ইংরেজি অক্ষর, সংখ্যা, - আর _ চলবে (যেমন EID25)।',
            'code.unique' => 'এই কোড আগে থেকেই আছে।',
            'value.max' => 'শতকরা ছাড় ১০০-র বেশি হতে পারে না।',
            'ends_at.after' => 'শেষের সময় শুরুর সময়ের (বা এখনকার) পরে হতে হবে।',
            '*.required' => 'শর্তটি টিক দিয়েছেন, তাই এর মান দিতে হবে।',
            'book_ids.required' => 'অন্তত একটি বই বাছুন।',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        $percent = $this->input('type') === Coupon::Percent;

        return [
            'code' => $this->validated('code'),
            'note' => $this->validated('note'),
            'type' => $this->validated('type'),
            'value' => (int) $this->validated('value'),
            'max_discount' => $percent && $this->boolean('use_cap') ? (int) $this->validated('max_discount') : null,
            'min_order_amount' => $this->boolean('use_min_order') ? (int) $this->validated('min_order_amount') : null,
            'starts_at' => $this->boolean('use_start') ? $this->validated('starts_at') : null,
            'ends_at' => $this->boolean('use_end') ? $this->validated('ends_at') : null,
            'max_uses' => $this->boolean('use_max_uses') ? (int) $this->validated('max_uses') : null,
            'max_uses_per_phone' => $this->boolean('use_per_phone') ? (int) $this->validated('max_uses_per_phone') : null,
            'only_selected_books' => $this->boolean('only_selected_books'),
            'not_with_sale_price' => $this->boolean('not_with_sale_price'),
            'is_active' => $this->boolean('is_active'),
        ];
    }

    /**
     * @return list<int>
     */
    public function bookIds(): array
    {
        return $this->boolean('only_selected_books') ? array_map('intval', $this->validated('book_ids') ?? []) : [];
    }
}
