{{-- A thin bar under the header showing how much of the article has been read. --}}
<div class="pointer-events-none fixed inset-x-0 top-16 z-20 h-0.5" aria-hidden="true">
    <div class="h-full origin-left bg-accent transition-transform duration-150" x-bind:style="`transform: scaleX(${progress / 100})`" style="transform: scaleX(0)"></div>
</div>
