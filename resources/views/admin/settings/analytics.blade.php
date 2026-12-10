<x-layouts.admin title="অ্যানালিটিক্স ও SEO">
    <x-admin.page-header title="অ্যানালিটিক্স ও SEO" description="Google Analytics দিয়ে দর্শক গোনা এবং Google Search Console দিয়ে সাইটের মালিকানা প্রমাণ। অ্যাকাউন্ট বদলাতে হলে শুধু নিচের দুটি কোড বদলালেই হয়, কোডে হাত দিতে হয় না।" />

    <form method="POST" action="{{ route('admin.settings.analytics.update') }}" class="grid gap-6">
        @csrf
        @method('PUT')

        <x-card title="Google Analytics 4" description="ফাঁকা বা বন্ধ থাকলে Google-এ কিছুই পাঠানো হয় না।">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2"><x-form.checkbox name="enabled" label="দর্শক ট্র্যাকিং চালু করুন" :checked="$analytics['enabled']" /></div>
                <x-form.field name="measurement_id" label="Measurement ID" :value="$analytics['measurement_id']" placeholder="G-XXXXXXXXXX" help="Analytics → Admin → Data streams → আপনার ওয়েব স্ট্রিম। “G-” দিয়ে শুরু।" />
                <div class="self-end"><x-form.checkbox name="skip_staff" label="লগইন করা স্টাফের ভিজিট গুনবেন না" :checked="$analytics['skip_staff']" /></div>
            </div>
        </x-card>

        <x-card title="Google Search Console" description="HTML tag পদ্ধতিতে মালিকানা যাচাই। Google যে meta ট্যাগ দেয়, সেটা পুরোটাই পেস্ট করতে পারেন।">
            <x-form.field name="search_console_token" label="যাচাইয়ের কোড" :value="$analytics['search_console_token']" placeholder='<meta name="google-site-verification" content="…" />' />
        </x-card>

        <x-card title="Sitemap">
            <p class="text-sm text-ink-muted">সাইটের পেজের তালিকা নিজে থেকে তৈরি হয়: <a href="{{ url('/sitemap.xml') }}" target="_blank" rel="noopener" class="font-semibold text-brand hover:underline">{{ url('/sitemap.xml') }}</a>। এই ঠিকানাটা Search Console-এর Sitemaps অংশে একবার জমা দিন।</p>
        </x-card>

        <div><x-button type="submit">সেভ করুন</x-button></div>
    </form>
</x-layouts.admin>
