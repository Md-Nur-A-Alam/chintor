<x-layouts.admin title="চ্যাট বাটন">
    <x-admin.page-header title="চ্যাট বাটন" description="ওয়েবসাইটের কোণে ভাসমান WhatsApp বাটন — কে দেখবে, কেমন দেখাবে, কোথায় থাকবে সব এখান থেকে ঠিক হয়।" />

    <form method="POST" action="{{ route('admin.settings.chat-button.update') }}" enctype="multipart/form-data" class="grid gap-6">
        @csrf
        @method('PUT')

        <x-card title="চালু ও নম্বর">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2"><x-form.checkbox name="enabled" label="চ্যাট বাটন চালু রাখুন" :checked="$chat['enabled']" /></div>
                <x-form.field name="number" label="WhatsApp নম্বর" :value="$chat['number']" placeholder="ফাঁকা থাকলে যোগাযোগ সেটিংসের নম্বর" :help="'যোগাযোগ সেটিংসের নম্বর: '.($contact['whatsapp'] ?: 'দেওয়া নেই')" />
                <x-form.checkbox name="book_message" label="বইয়ের পেজে বার্তায় বইয়ের নাম জুড়ে দিন" :checked="$chat['book_message']" />
                <x-form.textarea name="message_bn" label="প্রথম বার্তা (বাংলা)" :value="$chat['message_bn']" rows="2" help="ফাঁকা থাকলে ডিফল্ট বার্তা যাবে" />
                <x-form.textarea name="message_en" label="প্রথম বার্তা (English)" :value="$chat['message_en']" rows="2" />
            </div>
        </x-card>

        <x-card title="চেহারা">
            <div class="grid gap-4 md:grid-cols-2">
                <x-form.select name="size" label="আকার" :value="$chat['size']" :options="['sm' => 'ছোট', 'md' => 'মাঝারি', 'lg' => 'বড়']" />
                <x-form.select name="shape" label="আকৃতি" :value="$chat['shape']" :options="['circle' => 'গোল', 'square' => 'চতুর্ভুজ', 'rounded' => 'গোল-কোণা চতুর্ভুজ']" />
                <x-form.select name="side" label="কোন পাশে" :value="$chat['side']" :options="['right' => 'ডান-নিচে', 'left' => 'বাম-নিচে']" />
                <x-form.select name="devices" label="কোন ডিভাইসে দেখাবে" :value="$chat['devices']" :options="['all' => 'সব', 'mobile' => 'শুধু মোবাইল', 'desktop' => 'শুধু ডেস্কটপ']" />
                <div class="grid gap-1.5">
                    <label for="chat-color" class="text-sm font-medium text-ink">রং</label>
                    <input id="chat-color" type="color" name="color" value="{{ old('color', $chat['color']) }}" class="h-11 w-24 cursor-pointer rounded-xl bg-surface ring-1 ring-line-strong">
                    @error('color')<p class="text-sm text-accent-ink">{{ $message }}</p>@enderror
                </div>
                <x-form.checkbox name="glow" label="পেছনে মৃদু গ্লো (স্পন্দন) থাকুক" :checked="$chat['glow']" />
            </div>
            <div class="mt-4"><x-form.image name="icon" label="নিজের আইকন (ঐচ্ছিক)" :value="$chat['icon_url']" help="না দিলে ডিফল্ট চ্যাট আইকন দেখাবে। স্বচ্ছ ব্যাকগ্রাউন্ডের PNG ভালো।" /></div>
        </x-card>

        <div><x-button type="submit">সেভ করুন</x-button></div>
    </form>
</x-layouts.admin>
