{{-- One found message under the heading of its day. Needs `item` and `index` of an x-for,
     `active`, `startsDay()` and `choose()` around it. --}}
<div>
    <h3 x-show="startsDay(index)" x-text="item.day" dusk="search-day" class="px-3 pb-1 pt-3 text-xs font-semibold text-zinc-500 dark:text-zinc-400"></h3>
    <button type="button" dusk="search-result" x-on:click="choose(index)" x-bind:data-row="index"
        x-bind:data-active="(index === active).toString()" x-bind:aria-current="index === active ? 'true' : false"
        {{ $attributes->class('flex w-full min-w-0 cursor-pointer items-center gap-3 rounded-lg px-3 py-2 text-start outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 data-[active=true]:bg-zinc-100 dark:hover:bg-zinc-800 dark:data-[active=true]:bg-zinc-800') }}>
        <x-wirechat::search.avatar ::src="(item.chat ? item.chatAvatar : item.avatar) || null" ::data-group="!!item.group" />
        <span class="min-w-0 flex-1">
            <span class="flex items-baseline gap-2">
                <span class="min-w-0 flex-1 truncate text-sm font-semibold text-zinc-900 dark:text-white" dir="auto" x-text="item.chat || item.sender"></span>
                <time class="shrink-0 text-xs tabular-nums text-zinc-500 dark:text-zinc-400" x-text="item.clock || item.time" x-bind:title="item.time"></time>
            </span>
            <span x-show="item.chat && item.sender !== item.chat" class="block truncate text-xs font-medium text-primary-700 dark:text-primary-300" dir="auto" x-text="item.sender"></span>
            <span class="flex min-w-0 items-center gap-1 text-sm text-zinc-600 dark:text-zinc-300">
                <span x-show="item.kind === 'photo'" class="contents"><x-wirechat::glyph name="photo" class="me-0!" /><span class="sr-only">{{ __('wirechat::chat.search.media') }}</span></span>
                <span x-show="item.kind === 'video' || item.kind === 'video-message'" class="contents"><x-wirechat::glyph name="play" class="me-0!" /><span class="sr-only">{{ __('wirechat::chat.search.media') }}</span></span>
                <span x-show="item.kind === 'voice'" class="contents"><x-wirechat::glyph name="voice" class="me-0!" /><span class="sr-only">{{ __('wirechat::chat.search.voice') }}</span></span>
                <span x-show="item.kind === 'music'" class="contents"><x-wirechat::glyph name="music" class="me-0!" /><span class="sr-only">{{ __('wirechat::chat.search.music') }}</span></span>
                <span x-show="item.kind === 'file'" class="contents"><x-wirechat::glyph name="file" class="me-0!" /><span class="sr-only">{{ __('wirechat::chat.search.files') }}</span></span>
                <span x-show="item.links && item.links.length" class="contents"><x-wirechat::glyph name="link" class="me-0!" /><span class="sr-only">{{ __('wirechat::chat.search.links') }}</span></span>
                <span class="min-w-0 truncate" dir="auto">
                    <template x-for="(part, at) in (item.parts && item.parts.length ? item.parts : item.nameParts || [])" :key="at"><span x-text="part.t" x-bind:data-hit="part.hit.toString()" class="data-[hit=true]:rounded-xs data-[hit=true]:bg-yellow-200 data-[hit=true]:font-semibold data-[hit=true]:text-zinc-900"></span></template>
                </span>
                <span x-show="item.length || (item.name && !item.text && item.size)" class="shrink-0 text-xs tabular-nums text-zinc-500 dark:text-zinc-400" dir="ltr" x-text="item.length || item.size"></span>
            </span>
            <span x-show="item.name && item.parts && item.parts.length" class="block truncate text-xs text-zinc-500 dark:text-zinc-400" dir="auto">
                <template x-for="(part, at) in (item.parts && item.parts.length ? item.nameParts || [] : [])" :key="at"><span x-text="part.t" x-bind:data-hit="part.hit.toString()" class="data-[hit=true]:rounded-xs data-[hit=true]:bg-yellow-200 data-[hit=true]:font-semibold data-[hit=true]:text-zinc-900"></span></template>
            </span>
        </span>
        <img x-show="item.thumb" x-bind:src="item.thumb || null" alt="" loading="lazy" decoding="async" class="size-11 shrink-0 rounded-md object-cover">
    </button>
</div>
