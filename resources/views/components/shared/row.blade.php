{{-- One file, link, voice or video message of a list; "item" is the Alpine variable. --}}
@props(['download' => false])
<li dusk="shared-row" {{ $attributes->class('flex flex-col gap-2 px-3 py-2') }}>
    <div class="flex min-w-0 items-center gap-2">
        <span x-show="item.attachment && tab === 'files'" aria-hidden="true" x-bind:data-category="item.category"
            class="flex size-12 shrink-0 flex-col items-center justify-center overflow-hidden rounded-lg bg-primary-600 text-white data-[category=archive]:bg-amber-700 data-[category=document]:bg-sky-700 data-[category=pdf]:bg-red-600 data-[category=sheet]:bg-emerald-700 data-[category=slides]:bg-orange-700">
            <x-wirechat::glyph name="file" class="me-0!" />
            <span class="max-w-full truncate px-0.5 text-[10px] font-semibold uppercase leading-tight" x-text="item.extension"></span>
        </span>
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium" dir="auto" x-show="item.name && tab !== 'voice'" x-text="item.name" x-bind:title="item.name"></p>
            <template x-for="link in (tab === 'links' ? item.links : [])" :key="link.url">
                <a x-bind:href="link.url" x-bind:title="link.url" target="_blank" rel="noopener noreferrer nofollow" dusk="shared-link"
                    class="flex min-w-0 items-center gap-1 rounded text-sm text-primary-700 underline outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-300">
                    <x-wirechat::glyph name="open" class="me-0!" :mirror="true" />
                    <span class="truncate" dir="ltr" x-text="link.label"></span>
                </a>
            </template>
            <p x-show="tab === 'links'" class="truncate text-sm text-zinc-600 dark:text-zinc-300" dir="auto" x-text="item.text"></p>
            <p class="wrap-anywhere text-xs text-zinc-500 dark:text-zinc-400" data-meta x-bind:title="item.time" x-text="meta(item)"></p>
        </div>
        @if ($download)
            <x-wirechat::shared.icon-button tag="a" glyph="download" :label="__('wirechat::chat.search.download')" x-show="item.url && tab !== 'links'"
                x-bind:href="item.url" x-bind:download="item.name" dusk="shared-download" />
        @endif
        <x-wirechat::shared.icon-button glyph="chat" :mirror="true" :label="__('wirechat::chat.search.show_in_chat')" x-on:click="showInChat(item)" dusk="shared-show" />
    </div>
    <template x-if="item.kind === 'voice' || item.kind === 'music'">
        <x-wirechat::shared.audio />
    </template>
    <template x-if="item.kind === 'video-message'">
        <x-wirechat::shared.note />
    </template>
</li>
