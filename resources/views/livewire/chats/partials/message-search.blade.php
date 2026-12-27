{{-- Search of all chats. --}}
<div x-data="wirechatGlobalSearch" wire:ignore data-url="{{ $searchUrl }}" data-chat-url="{{ $chatUrl }}" data-widget="{{ $isWidget ? '1' : '0' }}"
    x-on:wc-search-all.window="requested($event)">
    <dialog x-ref="dialog" dusk="message-search" x-on:close="closed()" x-on:click="closeOnBackdrop($event)" aria-label="{{ __('wirechat::chat.search.title') }}"
        class="wc-gradient-surface m-auto h-[min(40rem,calc(100dvh-2rem))] w-[min(32rem,calc(100vw-1rem))] flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white p-0 text-zinc-900 wc-shadow-raised backdrop:bg-black/50 open:flex dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
        <div class="border-b border-zinc-200 p-3 dark:border-zinc-700">
            <div class="flex items-center gap-1">
                <input type="search" x-model="q" x-on:input="typed()" maxlength="100" autofocus dusk="message-search-input"
                    placeholder="{{ __('wirechat::chat.search.placeholder') }}" aria-label="{{ __('wirechat::chat.search.title') }}"
                    class="min-h-10 min-w-0 flex-1 rounded-full border-0 bg-zinc-100 px-4 text-base text-zinc-900 focus:ring-2 focus:ring-primary-500 dark:bg-zinc-800 dark:text-white">
                <button type="button" x-on:click="close()" aria-label="{{ __('wirechat::chat.search.close') }}" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full hover:bg-zinc-100 dark:hover:bg-zinc-800">
                    <x-wirechat::icons.x class="size-5" />
                </button>
            </div>
            <div class="mt-2 flex items-center gap-1">
                <button type="button" x-on:click="calendar = !calendar" x-bind:aria-expanded="calendar.toString()" dusk="message-search-date"
                    class="min-h-9 cursor-pointer rounded-full border border-zinc-200 px-3 text-xs text-zinc-700 dark:border-zinc-700 dark:text-zinc-300">
                    <x-wirechat::glyph name="calendar" />
                    <span>{{ __('wirechat::chat.search.date') }}</span><span x-show="date" x-cloak x-text="': ' + dateLabel"></span>
                </button>
                <button type="button" x-show="date" x-cloak x-on:click="pickDate('')" dusk="message-search-date-clear" aria-label="{{ __('wirechat::chat.calendar.clear') }}"
                    class="grid size-9 cursor-pointer place-items-center rounded-full hover:bg-zinc-100 dark:hover:bg-zinc-800"><x-wirechat::glyph name="x" class="me-0!" /></button>
            </div>
            <div x-show="calendar" x-cloak class="mt-2 flex justify-center" x-on:wc-calendar-pick="pickDate($event.detail.date)">
                <x-wirechat::calendar x-effect="sync({ picked: date, max: today })" />
            </div>
            <x-wirechat::search-types />
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto p-1">
            <p x-show="!searched && !loading" class="p-4 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::chat.search.hint') }}</p>
            <p x-show="searched && !items.length" class="p-4 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::chat.search.none') }}</p>
            <template x-for="(item, index) in items" :key="item.id"><x-wirechat::search-result /></template>
            <button type="button" x-show="more" x-on:click="loadMore()" class="min-h-10 w-full cursor-pointer text-sm font-semibold text-primary-600 dark:text-primary-400"><x-wirechat::glyph name="down" />{{ __('wirechat::chat.search.more') }}</button>
        </div>
    </dialog>
</div>
