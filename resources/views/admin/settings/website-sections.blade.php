@use('App\Services\SiteFeatures')

<x-layouts.admin title="ওয়েবসাইটের অংশ">
    <x-admin.page-header title="ওয়েবসাইটের অংশ" description="কোনো অংশ বন্ধ করলে সেটির পেজ আর খোলে না এবং মেনু, ফুটার ও হোমপেজ থেকে তার সব লিংক সরে যায়। কিছুই মুছে যায় না — আবার চালু করলেই আগের মতো ফিরে আসে। অ্যাডমিন প্যানেলে সব কাজ আগের মতোই করা যায়।" />

    <form method="POST" action="{{ route('admin.settings.website-sections.update') }}" class="grid gap-6">
        @csrf
        @method('PUT')

        <x-card>
            <ul class="grid gap-4">
                @foreach (SiteFeatures::FEATURES as $key => $feature)
                    <li x-data="{ on: @js($features[$key]) }" class="flex items-start justify-between gap-6 rounded-2xl p-5 ring-1 ring-line ring-inset" x-bind:class="on ? 'bg-brand-soft/60' : 'bg-surface-muted'">
                        <div>
                            <p class="text-lg font-bold text-ink">{{ $feature['label'] }}</p>
                            <p class="mt-1 text-sm text-ink-muted">{{ $feature['help'] }}</p>
                            <p class="mt-2 text-sm font-semibold" x-bind:class="on ? 'text-brand' : 'text-accent-ink'" x-text="on ? 'চালু — ওয়েবসাইটে দেখাচ্ছে' : 'বন্ধ — ওয়েবসাইটে লুকানো'"></p>
                        </div>
                        <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                            <input type="hidden" name="features[{{ $key }}]" value="0">
                            <input type="checkbox" name="features[{{ $key }}]" value="1" x-model="on" @checked($features[$key]) class="peer sr-only" role="switch" aria-label="{{ $feature['label'] }}">
                            <span class="h-8 w-14 rounded-full bg-line-strong transition peer-checked:bg-brand peer-focus-visible:ring-2 peer-focus-visible:ring-focus"></span>
                            <span class="absolute left-1 size-6 rounded-full bg-white shadow transition peer-checked:translate-x-6"></span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </x-card>

        <div><x-button type="submit">সেভ করুন</x-button></div>
    </form>
</x-layouts.admin>
