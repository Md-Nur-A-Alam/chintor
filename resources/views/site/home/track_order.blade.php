{{-- Order tracking strip: order number + phone, no login needed. --}}
<section class="container-page py-8">
    <x-site.track-order-card data-reveal :title="$section['title']" :subtitle="$section['subtitle']" />
</section>
