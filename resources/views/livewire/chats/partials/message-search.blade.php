{{-- Search of all chats. --}}
<div x-data="wirechatGlobalSearch" wire:ignore data-url="{{ $searchUrl }}" data-chat-url="{{ $chatUrl }}" data-widget="{{ $isWidget ? '1' : '0' }}"
    data-results="{{ __('wirechat::search.results') }}" x-on:wc-search-all.window="requested($event)">
    <x-wirechat::native-dialog :surface="false" x-ref="dialog" dusk="message-search" x-on:close="closed()" x-on:cancel="cancelled($event)" x-on:click="closeOnBackdrop($event)" aria-label="{{ __('wirechat::chat.search.title') }}"
        class="wc-window-screen wc-gradient-surface m-auto h-dvh max-h-none w-screen max-w-none flex-col overflow-hidden border-zinc-200 bg-white p-0 text-zinc-900 wc-shadow-raised backdrop:bg-black/50 open:flex sm:h-[min(44rem,calc(100dvh-2rem))] sm:w-[min(32rem,calc(100vw-1rem))] sm:rounded-2xl sm:border dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
        <div class="border-b border-zinc-200 p-2 dark:border-zinc-700">
            <div class="flex items-center gap-1">
                <x-wirechat::search.field :label="__('wirechat::chat.search.title')" :placeholder="__('wirechat::chat.search.placeholder')" :clear="true"
                    x-ref="input" x-model="q" x-on:input="typed()" x-on:keydown.enter.prevent="enter()" x-on:keydown.down.prevent="move(1)" x-on:keydown.up.prevent="move(-1)" autofocus dusk="message-search-input" />
                <x-wirechat::shared.icon-button glyph="x" :label="__('wirechat::chat.search.close')" x-on:click="close()" dusk="message-search-close" />
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-1">
                <x-wirechat::search.chip glyph="calendar" x-on:click="toggleCalendar()" x-bind:aria-expanded="calendar.toString()" dusk="message-search-date">
                    <span x-show="!since && !until">{{ __('wirechat::chat.search.date') }}</span><span x-show="since || until" x-cloak x-text="dateText()"></span>
                </x-wirechat::search.chip>
                <x-wirechat::shared.icon-button glyph="x" :label="__('wirechat::chat.calendar.clear')" x-show="since || until" x-cloak x-on:click="clearDates()" dusk="message-search-date-clear" />
            </div>
            <x-wirechat::search-types />
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
            <div x-show="calendar" x-cloak class="py-2">
                <x-wirechat::search.dates x-on:wc-calendar-pick="pickDate($event.detail.date)" />
            </div>
            <x-wirechat::search.results x-show="!calendar">
                <p class="p-4 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::chat.search.hint') }}</p>
            </x-wirechat::search.results>
        </div>
    </x-wirechat::native-dialog>
</div>
