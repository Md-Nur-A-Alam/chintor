@use('App\Services\CustomerDevices')
@use('App\Support\Districts')

<x-layouts.admin title="গ্রাহক">
    <x-admin.page-header title="গ্রাহক অ্যাকাউন্ট" description="ওয়েবসাইটে যারা অ্যাকাউন্ট খুলেছেন। একটি অ্যাকাউন্ট সর্বোচ্চ ৩টি ডিভাইসে চলে; এর বেশি হলে অ্যাকাউন্ট লক হয়, গ্রাহক কল করলে এখান থেকে আনলক করুন। পাসওয়ার্ড ভুলে গেলেও এখান থেকে অস্থায়ী পাসওয়ার্ড দিন।" />

    <form method="GET" class="mb-4 flex max-w-md gap-2">
        <input
            type="search"
            name="search"
            value="{{ $search }}"
            placeholder="নাম, ফোন বা ইমেইল"
            class="h-10 flex-1 rounded-xl bg-surface px-3.5 text-sm ring-1 ring-line-strong outline-none ring-inset focus:ring-2 focus:ring-focus"
        >
        <x-button type="submit" variant="secondary" size="sm"><x-icon name="search" class="size-4" /> খুঁজুন</x-button>
    </form>

    <x-admin.table :paginator="$customers">
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">নাম</th>
                <th class="px-4 py-3">যোগাযোগ</th>
                <th class="px-4 py-3">প্রোফাইল</th>
                <th class="px-4 py-3">অর্ডার / পরীক্ষা</th>
                <th class="px-4 py-3">ডিভাইস</th>
                <th class="px-4 py-3">যোগ দিয়েছেন</th>
                <th class="px-4 py-3 text-right">অবস্থা</th>
            </tr>
        </x-slot:head>

        @forelse ($customers as $customer)
            <tr class="hover:bg-surface-muted/50">
                <td class="px-4 py-3">
                    <p class="font-semibold text-ink">{{ $customer->name }}</p>
                    <p class="text-xs text-ink-subtle">
                        {{ collect([$customer->class_level ? "ক্লাস {$customer->class_level}" : null, $customer->school_name, $customer->district ? Districts::label($customer->district) : null])->filter()->join(' · ') }}
                    </p>
                </td>
                <td class="px-4 py-3 text-ink-muted">
                    <p>{{ $customer->phone ?? '—' }}</p>
                    <p class="text-xs">{{ $customer->email }}</p>
                </td>
                <td class="px-4 py-3"><x-badge :tone="$customer->profileCompletion() === 100 ? 'success' : 'neutral'">{{ $customer->profileCompletion() }}%</x-badge></td>
                <td class="px-4 py-3 text-ink-muted">
                    @if ($customer->orders_count > 0 && $customer->phone)
                        <a href="{{ route('admin.orders.index', ['search' => $customer->phone]) }}" class="font-semibold text-accent-ink hover:underline">{{ $customer->orders_count }}টি অর্ডার</a>
                    @else
                        {{ $customer->orders_count }}টি অর্ডার
                    @endif
                    · {{ $customer->exam_attempts_count }}টি পরীক্ষা
                </td>
                <td class="px-4 py-3">
                    @if ($customer->devices_locked_at)
                        <div class="grid justify-items-start gap-1.5">
                            <x-badge tone="danger">লক ({{ $customer->devices_locked_at->format('d M, h:i A') }})</x-badge>
                            <form method="POST" action="{{ route('admin.customers.devices.destroy', $customer) }}" onsubmit="return confirm('{{ $customer->name }}-এর অ্যাকাউন্ট আনলক করবেন? ফোনে কথা বলে নিশ্চিত হয়ে নিন।')">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="secondary" size="sm">আনলক করুন</x-button>
                            </form>
                        </div>
                    @else
                        <span class="text-ink-muted">{{ $customer->devices_count }}/{{ CustomerDevices::limit() }}</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-ink-muted">{{ $customer->created_at->format('d M Y') }}</td>
                <td class="px-4 py-3">
                    <form method="POST" action="{{ route('admin.customers.update', $customer) }}" class="flex items-center justify-end gap-2" @if ($customer->is_active) onsubmit="return confirm('{{ $customer->name }}-এর অ্যাকাউন্ট বন্ধ করবেন? তিনি আর লগইন করতে পারবেন না।')" @endif>
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="is_active" value="{{ $customer->is_active ? 0 : 1 }}">
                        <x-badge :tone="$customer->is_active ? 'success' : 'danger'">{{ $customer->is_active ? 'সক্রিয়' : 'বন্ধ' }}</x-badge>
                        <x-button type="submit" variant="ghost" size="sm">{{ $customer->is_active ? 'বন্ধ করুন' : 'চালু করুন' }}</x-button>
                    </form>
                    <form method="POST" action="{{ route('admin.customers.password.reset', $customer) }}" class="mt-1 flex justify-end" onsubmit="return confirm('{{ $customer->name }}-এর জন্য নতুন অস্থায়ী পাসওয়ার্ড বানাবেন? ফোনে পরিচয় নিশ্চিত হয়ে নিন।')">
                        @csrf
                        <x-button type="submit" variant="ghost" size="sm"><x-icon name="key" class="size-4" /> পাসওয়ার্ড রিসেট</x-button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-10 text-center text-ink-subtle">এখনো কোনো গ্রাহক অ্যাকাউন্ট নেই।</td></tr>
        @endforelse
    </x-admin.table>
</x-layouts.admin>
