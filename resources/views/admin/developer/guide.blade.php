<x-layouts.admin title="ডেভেলপার গাইড">
    <x-admin.page-header title="ডেভেলপার গাইড" description="উৎস: resources/docs/developer-guide.md — কোড বদলালে এই ফাইলটিও আপডেট করুন।" />

    @include('admin.developer._guide-tabs')

    <x-card>
        <!--no-translate--><article class="prose-chintor max-w-none">{!! $html !!}</article><!--/no-translate-->
    </x-card>
</x-layouts.admin>
