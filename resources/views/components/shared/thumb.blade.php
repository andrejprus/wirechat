{{-- One photo, video or GIF of a grid; "item" is the Alpine variable. A video is fetched once it is in view. --}}
@props([])
<button type="button" x-on:click="view(item)" x-bind:aria-label="[item.name, item.length, item.sender, item.time].filter(Boolean).join(', ')" x-bind:title="item.time"
    {{ $attributes->class('relative aspect-square w-full cursor-pointer overflow-hidden bg-zinc-100 outline-hidden focus-visible:z-1 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 dark:bg-zinc-800') }}>
    <img x-show="item.thumb" x-bind:src="item.thumb || null" alt="" loading="lazy" decoding="async" class="size-full object-cover">
    <template x-if="item.kind === 'video'">
        <span>
            <video x-intersect.once="$el.src = item.url + '#t=0.1'" muted playsinline preload="metadata" tabindex="-1" aria-hidden="true" class="pointer-events-none absolute inset-0 size-full object-cover"></video>
            <span class="absolute bottom-1 start-1 flex items-center gap-1 rounded bg-black/70 px-1 text-xs tabular-nums text-white" dir="ltr">
                <x-wirechat::glyph name="play" class="me-0! size-3! min-h-3! min-w-3! fill-current" />
                <span x-text="item.length || ''" data-duration></span>
            </span>
        </span>
    </template>
</button>
