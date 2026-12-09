<x-layouts.admin title="বইয়ের রিভিউ">
    <x-admin.page-header title="বইয়ের রিভিউ" description="ফিচার্ড রিভিউ বইয়ের পেজে সবার ওপরে দেখায়। হাইড করা রিভিউ ওয়েবসাইটে দেখায় না (গ্রাহকের কাছেও না)।" />

    <div class="mb-3 flex flex-wrap gap-2 text-sm">
        @foreach ([null => 'সব', 'featured' => 'ফিচার্ড', 'hidden' => 'হাইড করা'] as $key => $label)
            <a href="{{ route('admin.book-reviews.index', $key ? ['show' => $key] : []) }}" @class(['rounded-full px-3 py-1 ring-1 ring-line', 'bg-brand text-white' => $filter === $key])>{{ $label }}</a>
        @endforeach
    </div>

    <x-admin.table :paginator="$reviews">
        <x-slot:head>
            <tr><th class="px-4 py-3">রিভিউ</th><th class="px-4 py-3">বই</th><th class="px-4 py-3">অবস্থা</th><th class="px-4 py-3 text-right">অ্যাকশন</th></tr>
        </x-slot:head>
        @forelse ($reviews as $review)
            <tr>
                <td class="max-w-md px-4 py-3">
                    <p class="font-semibold text-ink">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }} <span class="font-normal text-ink-muted">— {{ $review->user->name }}</span></p>
                    <p class="mt-1 text-ink-muted">{{ \Illuminate\Support\Str::limit($review->body, 160) }}</p>
                    @if ($review->image_url)<a href="{{ $review->image_url }}" target="_blank" rel="noopener" class="text-xs text-brand hover:underline">ছবি দেখুন</a>@endif
                </td>
                <td class="px-4 py-3 text-ink-muted">{{ $review->book->translate('title', 'bn') }}</td>
                <td class="px-4 py-3">
                    <div class="flex flex-wrap gap-1">
                        @if ($review->is_featured)<x-badge tone="warning">ফিচার্ড</x-badge>@endif
                        @if ($review->is_hidden)<x-badge tone="danger">হাইড</x-badge>@else<x-badge tone="success">প্রকাশিত</x-badge>@endif
                        @if ($review->is_verified_purchase)<x-badge>যাচাইকৃত ক্রেতা</x-badge>@endif
                    </div>
                </td>
                <td class="px-4 py-3">
                    <div class="flex flex-wrap justify-end gap-2">
                        <form method="POST" action="{{ route('admin.book-reviews.update', $review) }}">@csrf @method('PUT')
                            <input type="hidden" name="action" value="{{ $review->is_featured ? 'unfeature' : 'feature' }}">
                            <x-button type="submit" variant="secondary" size="sm">{{ $review->is_featured ? 'ফিচার সরান' : 'ফিচার করুন' }}</x-button>
                        </form>
                        <form method="POST" action="{{ route('admin.book-reviews.update', $review) }}">@csrf @method('PUT')
                            <input type="hidden" name="action" value="{{ $review->is_hidden ? 'show' : 'hide' }}">
                            <x-button type="submit" variant="secondary" size="sm">{{ $review->is_hidden ? 'দেখান' : 'হাইড করুন' }}</x-button>
                        </form>
                        <form method="POST" action="{{ route('admin.book-reviews.destroy', $review) }}" onsubmit="return confirm('মুছে ফেলবেন?')">@csrf @method('DELETE')<x-button type="submit" variant="ghost" size="sm" class="text-accent-ink" aria-label="মুছুন"><x-icon name="trash" class="size-4" /></x-button></form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-4 py-8 text-center text-ink-muted">এখনো কোনো রিভিউ নেই।</td></tr>
        @endforelse
    </x-admin.table>
</x-layouts.admin>
