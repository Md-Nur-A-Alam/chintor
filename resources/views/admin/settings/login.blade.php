<x-layouts.admin title="গ্রাহক লগইন">
    <x-admin.page-header title="গ্রাহক লগইন" description="ওয়েবসাইটে গ্রাহকেরা ফোন বা ইমেইল আর পাসওয়ার্ড দিয়ে লগইন করেন। এর জন্য কিছু সেট করতে হয় না। নিচের অংশ শুধু “Google দিয়ে লগইন” চালু করার জন্য।" />

    <x-card class="mb-6">
        <div class="flex flex-wrap items-center gap-3">
            <span class="text-sm text-ink-muted">Google দিয়ে লগইন:</span>
            <x-badge :tone="$enabled ? 'success' : 'neutral'">{{ $enabled ? 'চালু' : 'বন্ধ (Client ID ও Secret দিন)' }}</x-badge>
        </div>
    </x-card>

    <form method="POST" action="{{ route('admin.settings.login.update') }}" class="grid gap-6">
        @csrf
        @method('PUT')

        <x-card title="Google OAuth ক্লায়েন্ট" description="Google Cloud Console → APIs & Services → Credentials → Create credentials → OAuth client ID (Web application)। ক্রেডেনশিয়াল এনক্রিপ্ট করে ডেটাবেসে রাখা হয়।">
            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <p class="text-sm font-medium text-ink">Authorized redirect URI (Google-এ এটা হুবহু বসান)</p>
                    <code class="rounded-xl bg-surface-muted px-3.5 py-2.5 text-sm break-all text-ink select-all">{{ $redirectUri }}</code>
                </div>
                <x-form.field name="client_id" label="Client ID" :value="$google['client_id']" placeholder="1234567890-abc.apps.googleusercontent.com" autocomplete="off" />
                <x-form.field
                    name="client_secret"
                    label="Client secret"
                    type="password"
                    autocomplete="off"
                    :placeholder="$savedSecret ?? 'সেট করা নেই'"
                    help="খালি রাখলে আগের secret-ই থাকবে।"
                />
                @if ($savedSecret)
                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-ink-muted">
                        <input type="checkbox" name="clear_secret" value="1" class="size-4 accent-[var(--accent)]"> সেভ করা secret মুছে ফেলুন (Google লগইন বন্ধ হবে)
                    </label>
                @endif
            </div>
        </x-card>

        <div><x-button type="submit">সেভ করুন</x-button></div>
    </form>
</x-layouts.admin>
