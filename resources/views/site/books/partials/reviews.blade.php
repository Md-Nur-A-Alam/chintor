@use('App\Support\Localization')

{{-- Reader reviews: summary, the list (featured first) and the customer's own form. --}}
@php
    $count = $reviews->count();
    $average = $count > 0 ? round($reviews->avg('rating'), 1) : null;
    $customer = auth('customer')->user();
@endphp

<section id="reviews" class="mt-10">
    <h2 class="text-2xl font-bold text-ink">{{ __('site.review.title') }}</h2>

    @if (session('status'))
        <p class="mt-3 rounded-2xl bg-brand-soft p-3 text-sm font-semibold text-brand">{{ session('status') }}</p>
    @endif

    @if ($average !== null)
        <p class="mt-2 flex items-center gap-2 text-ink-muted">
            <span class="flex text-amber-500" aria-hidden="true">@for ($i = 1; $i <= 5; $i++)<x-icon name="star" @class(['size-5', 'opacity-25' => $i > round($average)]) />@endfor</span>
            {{ __('site.review.average', ['rating' => Localization::digits($average), 'count' => Localization::digits($count)]) }}
        </p>
    @else
        <p class="mt-2 text-ink-muted">{{ __('site.review.none') }}</p>
    @endif

    <div class="mt-5 grid gap-4">
        @foreach ($reviews as $review)
            <article @class(['rounded-2xl bg-surface p-5 ring-1', 'ring-accent/40' => $review->is_featured, 'ring-line' => ! $review->is_featured])>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <x-avatar :user="$review->user" size="size-9" class="text-sm" />
                    <span class="flex text-amber-500" role="img" aria-label="{{ __('site.review.stars', ['count' => Localization::digits($review->rating)]) }}">@for ($i = 1; $i <= 5; $i++)<x-icon name="star" @class(['size-4', 'opacity-25' => $i > $review->rating]) />@endfor</span>
                    <span class="font-semibold text-ink">{{ \Illuminate\Support\Str::words($review->user->name, 1, '') }}</span>
                    @if ($review->is_verified_purchase)<x-badge tone="success">{{ __('site.review.verified') }}</x-badge>@endif
                    @if ($review->is_featured)<x-badge tone="warning">{{ __('site.review.featured') }}</x-badge>@endif
                    <time class="text-xs text-ink-subtle" datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->translatedFormat('j F Y') }}</time>
                </div>
                <p class="mt-2 whitespace-pre-line text-ink">{{ $review->body }}</p>
                @if ($review->image_url)
                    <a href="{{ $review->image_url }}" target="_blank" rel="noopener" class="mt-3 inline-block"><img src="{{ $review->image_url }}" alt="" loading="lazy" class="max-h-48 rounded-xl ring-1 ring-line"></a>
                @endif
                @if ($review->staff_reply)
                    <div class="mt-3 rounded-xl bg-brand-soft p-3 text-sm">
                        <p class="font-semibold text-brand">{{ __('site.review.reply_from') }}</p>
                        <p class="mt-1 whitespace-pre-line text-ink">{{ $review->staff_reply }}</p>
                    </div>
                @endif
            </article>
        @endforeach
    </div>

    <div class="mt-6 rounded-2xl bg-surface-muted p-5">
        @if ($customer)
            <h3 class="font-bold text-ink">{{ $myReview ? __('site.review.edit') : __('site.review.write') }}</h3>
            <form method="POST" action="{{ route('books.reviews.store', $book) }}" enctype="multipart/form-data" class="mt-3 grid gap-3">
                @csrf
                <fieldset>
                    <legend class="text-sm font-medium text-ink">{{ __('site.review.rating') }}</legend>
                    <div class="mt-1 flex flex-wrap gap-3">
                        @foreach ([5, 4, 3, 2, 1] as $stars)
                            <label class="flex items-center gap-1 text-sm text-ink"><input type="radio" name="rating" value="{{ $stars }}" required @checked((int) old('rating', $myReview?->rating) === $stars)> {{ Localization::digits($stars) }} <x-icon name="star" class="size-4 text-amber-500" /></label>
                        @endforeach
                    </div>
                    @error('rating')<p class="text-sm text-accent-ink">{{ $message }}</p>@enderror
                </fieldset>
                <x-form.textarea name="body" :label="__('site.review.opinion')" :value="$myReview?->body" :rows="4" required />
                <div class="grid gap-1.5">
                    <label for="review-image" class="text-sm font-medium text-ink">{{ __('site.review.photo') }}</label>
                    <input id="review-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="text-sm text-ink-muted">
                    @error('image')<p class="text-sm text-accent-ink">{{ $message }}</p>@enderror
                    @if ($myReview?->image_url)<x-form.checkbox name="remove_image" :label="__('site.review.remove_photo')" />@endif
                </div>
                <div><x-button type="submit">{{ __('site.review.submit') }}</x-button></div>
            </form>
            @if ($myReview)
                <form method="POST" action="{{ route('books.reviews.destroy', $book) }}" class="mt-2">@csrf @method('DELETE')<button type="submit" class="text-sm font-semibold text-accent-ink hover:underline">{{ __('site.review.delete') }}</button></form>
            @endif
        @else
            <x-button :href="route('account.login')" variant="secondary">{{ __('site.review.login') }}</x-button>
        @endif
    </div>
</section>
