<x-layouts.admin :title="$importer->label().' — বাল্ক আপলোড'">
    <x-admin.page-header :title="$importer->label().' — বাল্ক আপলোড'" description="Excel, CSV বা JSON ফাইল দিয়ে একসাথে অনেকগুলো যোগ করুন। যে সারি ঠিক সেটি যোগ হয়; যে সারিতে ভুল বা ডুপ্লিকেট সেটি বাদ যায় এবং নিচে কারণসহ দেখানো হয়।" />

    @if (! empty($fileError))
        <div class="mb-4 rounded-2xl bg-accent-soft p-4 text-sm font-semibold text-accent-ink">{{ $fileError }}</div>
    @endif

    @if ($report)
        <section class="mb-6 rounded-card bg-surface p-5 shadow-card ring-1 ring-line">
            <h2 class="text-lg font-bold text-ink">{{ $report->dryRun ? 'যাচাইয়ের ফল (কিছু সেভ হয়নি)' : 'আপলোডের ফল' }}</h2>
            <div class="mt-3 flex flex-wrap gap-2">
                <x-badge tone="success">{{ $report->dryRun ? 'ঠিক আছে' : 'যোগ হয়েছে' }}: {{ $report->created }}</x-badge>
                <x-badge tone="warning">ডুপ্লিকেট: {{ $report->duplicateCount() }}</x-badge>
                <x-badge tone="danger">ভুল: {{ $report->errorCount() }}</x-badge>
            </div>

            @if ($report->warnings !== [])
                <div class="mt-4 rounded-2xl bg-surface-muted p-4 text-sm">
                    <p class="font-semibold text-ink">সতর্কতা — এই সারিগুলো যোগ হয়েছে, কিন্তু কিছু ফাইল মেলেনি:</p>
                    <ul class="mt-2 grid gap-1 text-ink-muted">
                        @foreach ($report->warnings as $warning)<li>সারি {{ $warning['row'] }}: {{ $warning['message'] }}</li>@endforeach
                    </ul>
                    <p class="mt-2 text-ink-subtle">বইয়ের এডিট পেজে “ফাইল লাইব্রেরি থেকে বাছুন” ড্রপডাউন দিয়ে হাতে জুড়ে নিন, বা ফাইল আপলোড করে আবার দিন।</p>
                </div>
            @endif

            @if ($report->rejected !== [])
                <p class="mt-4 text-sm text-ink-muted">নিচের সারিগুলো যোগ হয়নি। ফাইলে ঠিক করে আবার দিন — যেগুলো যোগ হয়ে গেছে সেগুলো ডুপ্লিকেট হিসেবে বাদ যাবে, দুবার ঢুকবে না।</p>
                <x-admin.table>
                    <x-slot:head>
                        <tr><th class="px-4 py-3">সারি</th><th class="px-4 py-3">ধরন</th><th class="px-4 py-3">সমস্যা</th></tr>
                    </x-slot:head>
                    @foreach ($report->rejected as $item)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-ink">{{ $item['row'] }}</td>
                            <td class="px-4 py-3"><x-badge :tone="$item['duplicate'] ? 'warning' : 'danger'">{{ $item['duplicate'] ? 'ডুপ্লিকেট' : 'ভুল' }}</x-badge></td>
                            <td class="px-4 py-3 text-ink-muted">{{ $item['message'] }}</td>
                        </tr>
                    @endforeach
                </x-admin.table>
            @endif
        </section>
    @endif

    <section class="mb-6 rounded-card bg-surface p-5 shadow-card ring-1 ring-line">
        <h2 class="text-lg font-bold text-ink">১. নমুনা ফাইল নামান</h2>
        <p class="mt-1 text-sm text-ink-muted">প্রথম সারির কলামের নাম বদলাবেন না; তার নিচের উদাহরণ সারি মুছে নিজের ডেটা বসান। Excel-এ সাধারণ <strong>.xlsx</strong> হিসেবে সেভ করুন (CSV-তে বাংলা ভাঙতে পারে)। একবারে সর্বোচ্চ {{ \App\Services\BulkImport\SpreadsheetReader::MAX_ROWS }}টি সারি।</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <x-button :href="route('admin.bulk-import.sample', [$importer->key(), 'xlsx'])" variant="secondary" size="sm">Excel নমুনা (.xlsx)</x-button>
            <x-button :href="route('admin.bulk-import.sample', [$importer->key(), 'json'])" variant="secondary" size="sm">JSON নমুনা</x-button>
        </div>

        <x-admin.table class="mt-4">
            <x-slot:head>
                <tr><th class="px-4 py-3">কলাম</th><th class="px-4 py-3">কী দেবেন</th></tr>
            </x-slot:head>
            @foreach ($importer->columns() as $column => $help)
                <tr><td class="px-4 py-2 font-mono text-xs text-ink">{{ $column }}</td><td class="px-4 py-2 text-ink-muted">{{ $help }}</td></tr>
            @endforeach
        </x-admin.table>
    </section>

    <section class="rounded-card bg-surface p-5 shadow-card ring-1 ring-line">
        <h2 class="text-lg font-bold text-ink">২. ফাইল আপলোড করুন</h2>
        <form method="POST" action="{{ route('admin.bulk-import.import', $importer->key()) }}" enctype="multipart/form-data" class="mt-3 grid gap-3">
            @csrf
            <input type="file" name="file" accept=".xlsx,.csv,.json" required class="block w-full rounded-2xl border border-line bg-surface-muted p-3 text-sm">
            @error('file')<p class="text-sm font-semibold text-accent-ink">{{ $message }}</p>@enderror
            <label class="flex items-center gap-2 text-sm text-ink"><input type="checkbox" name="dry_run" value="1" class="size-4 rounded"> শুধু যাচাই করুন, সেভ করবেন না</label>
            <div><x-button type="submit">আপলোড</x-button></div>
        </form>
    </section>
</x-layouts.admin>
