@use('App\Models\Coupon')
@use('App\Support\Money')

<x-layouts.admin title="কুপন কোড">
    <x-admin.page-header title="কুপন কোড" description="কুপন ওয়েবসাইটে কোথাও দেখানো হয় না। বিজ্ঞাপন, রেফারেল বা মেসেজের মাধ্যমে ক্রেতাকে কোডটি জানান; ক্রেতা অর্ডারের সময় নিজে লিখলে তবেই ছাড় পাবেন।">
        <x-slot:actions>
            <x-button :href="route('admin.coupons.create')" size="sm"><x-icon name="plus" class="size-4" /> নতুন কুপন</x-button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.table :paginator="$coupons">
        <x-slot:head>
            <tr><th class="px-4 py-3">কোড</th><th class="px-4 py-3">ছাড়</th><th class="px-4 py-3">ব্যবহার</th><th class="px-4 py-3">মেয়াদ</th><th class="px-4 py-3">অবস্থা</th><th class="px-4 py-3 text-right">অ্যাকশন</th></tr>
        </x-slot:head>
        @forelse ($coupons as $coupon)
            @php
                $expired = $coupon->ends_at?->isPast();
                $notStarted = $coupon->starts_at?->isFuture();
                $usedUp = $coupon->max_uses !== null && $coupon->redemptions_count >= $coupon->max_uses;
            @endphp
            <tr>
                <td class="px-4 py-3"><p class="font-mono font-bold text-ink">{{ $coupon->code }}</p>@if ($coupon->note)<p class="text-xs text-ink-subtle">{{ $coupon->note }}</p>@endif</td>
                <td class="px-4 py-3 text-ink-muted">{{ $coupon->type === Coupon::Percent ? $coupon->value.'%' : Money::taka($coupon->value, 'bn') }}@if ($coupon->min_order_amount) <span class="block text-xs">{{ Money::taka($coupon->min_order_amount, 'bn') }}+ অর্ডারে</span>@endif</td>
                <td class="px-4 py-3 text-ink-muted">{{ $coupon->redemptions_count }}@if ($coupon->max_uses) / {{ $coupon->max_uses }}@endif বার<span class="block text-xs">মোট ছাড়: {{ Money::taka((int) $coupon->redemptions_sum_discount_amount, 'bn') }}</span></td>
                <td class="px-4 py-3 text-xs text-ink-muted">{{ $coupon->starts_at?->format('d M Y, h:i A') ?? 'শুরুর সীমা নেই' }}<br>{{ $coupon->ends_at?->format('d M Y, h:i A') ?? 'শেষের সীমা নেই' }}</td>
                <td class="px-4 py-3">
                    @if (! $coupon->is_active)<x-badge tone="danger">বন্ধ</x-badge>
                    @elseif ($expired)<x-badge tone="danger">মেয়াদ শেষ</x-badge>
                    @elseif ($usedUp)<x-badge tone="danger">সীমা শেষ</x-badge>
                    @elseif ($notStarted)<x-badge tone="info">শুরু হয়নি</x-badge>
                    @else<x-badge tone="success">চালু</x-badge>@endif
                </td>
                <td class="px-4 py-3 text-right">
                    <x-button :href="route('admin.coupons.edit', $coupon)" variant="ghost" size="sm"><x-icon name="pencil" class="size-4" /> এডিট</x-button>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-10 text-center text-ink-subtle">এখনো কোনো কুপন নেই।</td></tr>
        @endforelse
    </x-admin.table>
</x-layouts.admin>
