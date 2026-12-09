@use('App\Http\Middleware\AdminLanguage')

{{-- Switches the admin panel between Bangla and English. --}}
@php($isEnglish = AdminLanguage::current() === 'en')

<form method="POST" action="{{ route('admin.language') }}" {{ $attributes }}>
    @csrf
    <input type="hidden" name="locale" value="{{ $isEnglish ? 'bn' : 'en' }}">
    <button
        type="submit"
        lang="{{ $isEnglish ? 'bn' : 'en' }}"
        class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-full px-3 text-sm font-semibold text-ink-muted ring-1 ring-line ring-inset transition-colors hover:bg-surface-muted hover:text-ink"
    >
        <x-icon name="globe" class="size-4" />
        {{ $isEnglish ? 'বাংলা' : 'English' }}
    </button>
</form>
