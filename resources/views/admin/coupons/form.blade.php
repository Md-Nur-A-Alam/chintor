@use('App\Models\Coupon')

@php
    $isEditing = $coupon->exists;
    $stamp = fn ($value) => old($value, $coupon->{$value}?->format('Y-m-d\TH:i'));
    $flag = fn (string $name, bool $default) => old($name, $default) ? 'true' : 'false';
    $selectedBooks = array_map('intval', old('book_ids', $coupon->books?->pluck('id')->all() ?? []));
@endphp

<x-layouts.admin :title="$isEditing ? 'কুপন এডিট' : 'নতুন কুপন'">
    <x-admin.page-header :title="$isEditing ? 'কুপন '.$coupon->code : 'নতুন কুপন'" :description="$isEditing ? 'এই কুপন এ পর্যন্ত '.$coupon->redemptions_count.' বার ব্যবহার হয়েছে।' : null" />

    <form
        method="POST"
        action="{{ $isEditing ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}"
        class="grid gap-6"
        x-data="{
            type: @js(old('type', $coupon->type)),
            cap: {{ $flag('use_cap', $coupon->max_discount !== null) }},
            minOrder: {{ $flag('use_min_order', $coupon->min_order_amount !== null) }},
            start: {{ $flag('use_start', $coupon->starts_at !== null) }},
            end: {{ $flag('use_end', $coupon->ends_at !== null) }},
            maxUses: {{ $flag('use_max_uses', $coupon->max_uses !== null) }},
            perPhone: {{ $flag('use_per_phone', $coupon->max_uses_per_phone !== null) }},
            books: {{ $flag('only_selected_books', (bool) $coupon->only_selected_books) }},
        }"
    >
        @csrf
        @if ($isEditing) @method('PUT') @endif

        <x-card title="কুপনের ছাড়">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.field name="code" label="কুপন কোড" :value="$coupon->code" placeholder="EID25" required help="ইংরেজি অক্ষর ও সংখ্যা। ক্রেতা ছোট বা বড় হাতের যেভাবেই লিখুক চলবে।" />
                <x-form.field name="note" label="নিজেদের জন্য নোট (ক্রেতা দেখবে না)" :value="$coupon->note" placeholder="যেমন: ফেসবুক বিজ্ঞাপন, ডিসেম্বর" />
                <div class="grid gap-1.5">
                    <label for="field-type" class="text-sm font-medium text-ink">ছাড়ের ধরন</label>
                    <select id="field-type" name="type" x-model="type" class="h-11 w-full rounded-xl bg-surface px-3.5 text-ink ring-1 ring-line-strong ring-inset">
                        <option value="{{ Coupon::Fixed }}">নির্দিষ্ট টাকা (৳)</option>
                        <option value="{{ Coupon::Percent }}">শতকরা (%)</option>
                    </select>
                </div>
                <x-form.field name="value" type="number" label="ছাড়ের পরিমাণ" :value="$coupon->value" min="1" required help="টাকা বা শতাংশ, উপরের ধরন অনুযায়ী।" />
            </div>
            <div class="mt-4"><x-form.checkbox name="is_active" label="কুপনটি চালু" :checked="$coupon->is_active" /></div>
        </x-card>

        <x-card title="শর্ত" description="যে শর্তগুলো লাগবে শুধু সেগুলোতে টিক দিন। টিক না দিলে সেই শর্ত প্রযোজ্য হবে না।">
            <div class="grid gap-5">
                <div x-show="type === '{{ Coupon::Percent }}'" class="grid gap-3 rounded-2xl p-4 ring-1 ring-line ring-inset">
                    <x-form.checkbox name="use_cap" label="সর্বোচ্চ ছাড়ের সীমা রাখব" x-model="cap" help="যেমন ১০% ছাড়, কিন্তু ১০০ টাকার বেশি নয়।" />
                    <div x-show="cap"><x-form.field name="max_discount" type="number" label="সর্বোচ্চ ছাড় (৳)" :value="$coupon->max_discount" min="1" /></div>
                </div>

                <div class="grid gap-3 rounded-2xl p-4 ring-1 ring-line ring-inset">
                    <x-form.checkbox name="use_min_order" label="ন্যূনতম অর্ডারের পরিমাণ লাগবে" x-model="minOrder" help="বইয়ের দামের যোগফল (ডেলিভারি চার্জ বাদে) এর বেশি হলে তবেই কোড চলবে।" />
                    <div x-show="minOrder"><x-form.field name="min_order_amount" type="number" label="ন্যূনতম অর্ডার (৳)" :value="$coupon->min_order_amount" min="1" /></div>
                </div>

                <div class="grid gap-3 rounded-2xl p-4 ring-1 ring-line ring-inset">
                    <p class="text-sm font-semibold text-ink">মেয়াদ</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="grid gap-3">
                            <x-form.checkbox name="use_start" label="এই তারিখের আগে ব্যবহার করা যাবে না" x-model="start" />
                            <div x-show="start"><x-form.field name="starts_at" type="datetime-local" label="শুরুর সময়" :value="$stamp('starts_at')" /></div>
                        </div>
                        <div class="grid gap-3">
                            <x-form.checkbox name="use_end" label="এই তারিখের পরে ব্যবহার করা যাবে না" x-model="end" />
                            <div x-show="end"><x-form.field name="ends_at" type="datetime-local" label="শেষের সময়" :value="$stamp('ends_at')" /></div>
                        </div>
                    </div>
                </div>

                <div class="grid gap-3 rounded-2xl p-4 ring-1 ring-line ring-inset">
                    <p class="text-sm font-semibold text-ink">ব্যবহারের সীমা</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="grid gap-3">
                            <x-form.checkbox name="use_max_uses" label="মোট ব্যবহারের সীমা (সবাই মিলে)" x-model="maxUses" help="যেমন ২০ দিলে ২০টি অর্ডারের পর কোডটি আর চলবে না।" />
                            <div x-show="maxUses"><x-form.field name="max_uses" type="number" label="সর্বোচ্চ কতবার" :value="$coupon->max_uses" min="1" /></div>
                        </div>
                        <div class="grid gap-3">
                            <x-form.checkbox name="use_per_phone" label="একই ফোন নম্বরে ব্যবহারের সীমা" x-model="perPhone" />
                            <div x-show="perPhone"><x-form.field name="max_uses_per_phone" type="number" label="একজন সর্বোচ্চ কতবার" :value="$coupon->max_uses_per_phone" min="1" /></div>
                        </div>
                    </div>
                </div>

                <div class="grid gap-3 rounded-2xl p-4 ring-1 ring-line ring-inset">
                    <x-form.checkbox name="only_selected_books" label="শুধু নির্বাচিত বইয়ে চলবে" x-model="books" help="টিক না দিলে সব বইয়ে চলবে।" />
                    <div x-show="books" class="grid max-h-64 gap-2 overflow-y-auto rounded-xl bg-surface-muted p-3">
                        @foreach ($books as $id => $title)
                            <label class="flex items-center gap-2 text-sm text-ink"><input type="checkbox" name="book_ids[]" value="{{ $id }}" @checked(in_array($id, $selectedBooks, true)) class="size-4 rounded accent-[var(--accent)]"> {{ $title }}</label>
                        @endforeach
                    </div>
                    @error('book_ids')<p class="text-sm text-accent-ink">{{ $message }}</p>@enderror
                </div>

                <x-form.checkbox name="not_with_sale_price" label="সময়-সীমার ছাড় চলাকালে এই কুপন চলবে না" :checked="$coupon->not_with_sale_price" help="টিক না দিলে কুপনের ছাড় বইয়ের ছাড়ের পরের দামের ওপর হিসাব হয়।" />
            </div>
        </x-card>

        <div class="flex flex-wrap items-center gap-3">
            <x-button type="submit">সেভ করুন</x-button>
            <a href="{{ route('admin.coupons.index') }}" class="text-sm font-medium text-ink-muted hover:underline">বাতিল</a>
        </div>
    </form>

    @if ($isEditing)
        <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" class="mt-6" onsubmit="return confirm('কুপনটি মুছবেন? ব্যবহার হয়ে থাকলে শুধু বন্ধ হবে।')">
            @csrf @method('DELETE')
            <x-button type="submit" variant="ghost" size="sm">কুপন মুছুন</x-button>
        </form>
    @endif
</x-layouts.admin>
