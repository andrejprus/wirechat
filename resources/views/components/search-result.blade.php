{{-- One found message. Needs `item` and `index` of an x-for, and `choose()`. --}}
<button type="button" dusk="search-result" x-on:click="choose(index)"
    {{ $attributes->class('flex w-full min-w-0 cursor-pointer items-center gap-3 rounded-lg px-3 py-2 text-start hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 dark:hover:bg-zinc-800') }}>
    <img x-show="item.thumb" x-bind:src="item.thumb || ''" alt="" loading="lazy" class="size-10 shrink-0 rounded object-cover">
    <span class="min-w-0 flex-1">
        <span class="flex items-baseline gap-2">
            <span class="min-w-0 flex-1 truncate text-sm font-semibold text-zinc-900 dark:text-white" x-text="item.chat || item.sender"></span>
            <span class="shrink-0 text-xs text-zinc-500 dark:text-zinc-400" x-text="item.time"></span>
        </span>
        <span class="block truncate text-sm text-zinc-600 dark:text-zinc-300" x-text="(item.chat && item.chat !== item.sender ? item.sender + ': ' : '') + (item.text || item.name || '') + (item.length ? ' · ' + item.length : '')"></span>
    </span>
</button>
