{{-- Search of this chat. It talks to the search route and never re-renders the chat. --}}
<div x-data="wirechatSearch" wire:ignore data-url="{{ $searchUrl }}" data-conversation="{{ $conversation->getKey() }}"
    data-counter="{{ __('wirechat::chat.search.counter') }}" data-none="{{ __('wirechat::chat.search.none') }}"
    x-on:wc-search-open.window="requested($event)" x-on:wc-calendar.window="dated($event)" x-on:keydown.escape.stop="close()"
    class="relative z-20">
    <div x-cloak x-show="open" dusk="search-bar" class="wc-gradient-surface border-b border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex items-center gap-1">
            <input x-ref="input" type="search" x-model="q" x-on:input="typed()" x-on:keydown.enter.prevent="step(1)" maxlength="100" dusk="search-input"
                placeholder="{{ __('wirechat::chat.search.placeholder') }}" aria-label="{{ __('wirechat::chat.search.title') }}"
                class="min-h-10 min-w-0 flex-1 rounded-full border-0 bg-zinc-100 px-4 text-base text-zinc-900 focus:ring-2 focus:ring-primary-500 dark:bg-zinc-800 dark:text-white">
            <button type="button" dusk="search-calendar-button" x-on:click="toggleCalendar()" aria-label="{{ __('wirechat::chat.search.calendar') }}" title="{{ __('wirechat::chat.search.calendar') }}"
                class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800">
                <svg aria-hidden="true" class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
            </button>
            <button type="button" dusk="search-close" x-on:click="close()" aria-label="{{ __('wirechat::chat.search.close') }}"
                class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800">
                <x-wirechat::icons.x class="size-5" />
            </button>
        </div>
        <div class="mt-1 flex items-center gap-1">
            @if ($conversation->isGroup())
                <button type="button" dusk="search-from" x-on:click="pickSender()" x-bind:aria-expanded="picking.toString()"
                    class="min-h-9 max-w-40 shrink-0 cursor-pointer truncate rounded-full border border-zinc-200 px-3 text-xs text-zinc-700 dark:border-zinc-700 dark:text-zinc-300"
                    ><x-wirechat::glyph name="user" /><span x-text="sender ? @js(__('wirechat::chat.search.from')) + ': ' + sender.name : @js(__('wirechat::chat.search.from'))">{{ __('wirechat::chat.search.from') }}</span></button>
            @endif
            <button type="button" x-show="date" x-cloak dusk="search-date-chip" x-on:click="clearDate()" aria-label="{{ __('wirechat::chat.search.date') }}: {{ __('wirechat::chat.search.close') }}"
                class="wc-gradient min-h-9 shrink-0 cursor-pointer rounded-full bg-primary-500 px-3 text-xs text-white"><span x-text="date"></span> <x-wirechat::glyph name="x" /></button>
            <span dusk="search-counter" role="status" class="min-w-0 flex-1 truncate px-1 text-xs tabular-nums text-zinc-600 dark:text-zinc-400" x-text="counter"></span>
            <button type="button" dusk="search-older" x-on:click="step(1)" x-bind:disabled="index + 1 >= total" aria-label="{{ __('wirechat::chat.search.older') }}"
                class="grid size-9 shrink-0 cursor-pointer place-items-center rounded-full hover:bg-zinc-100 disabled:opacity-40 dark:text-white dark:hover:bg-zinc-800"><x-wirechat::glyph name="up" class="me-0!" /></button>
            <button type="button" dusk="search-newer" x-on:click="step(-1)" x-bind:disabled="index <= 0" aria-label="{{ __('wirechat::chat.search.newer') }}"
                class="grid size-9 shrink-0 cursor-pointer place-items-center rounded-full hover:bg-zinc-100 disabled:opacity-40 dark:text-white dark:hover:bg-zinc-800"><x-wirechat::glyph name="down" class="me-0!" /></button>
            <button type="button" dusk="search-list-toggle" x-on:click="listed = !listed" x-show="total > 0" x-bind:aria-pressed="listed.toString()" aria-label="{{ __('wirechat::chat.search.list') }}" title="{{ __('wirechat::chat.search.list') }}"
                class="grid size-9 shrink-0 cursor-pointer place-items-center rounded-full hover:bg-zinc-100 aria-pressed:bg-zinc-100 dark:text-white dark:hover:bg-zinc-800 dark:aria-pressed:bg-zinc-800"><x-wirechat::glyph name="list" class="me-0!" /></button>
        </div>
        <x-wirechat::search-types />

        <div x-show="picking" x-cloak class="mt-1">
            <input x-ref="member" type="search" x-model="member" x-on:input.debounce.250ms="findSenders()" maxlength="100" dusk="search-member-input"
                placeholder="{{ __('wirechat::chat.search.members') }}" aria-label="{{ __('wirechat::chat.search.members') }}"
                class="min-h-9 w-full rounded-lg border border-zinc-200 bg-white px-3 text-base text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
            <ul class="max-h-48 overflow-y-auto">
                <li x-show="sender"><button type="button" x-on:click="from(null)" class="min-h-10 w-full cursor-pointer rounded-lg px-3 text-start text-sm hover:bg-zinc-100 dark:text-white dark:hover:bg-zinc-800"><x-wirechat::glyph name="users" />{{ __('wirechat::chat.search.anyone') }}</button></li>
                <template x-for="person in senders" :key="person.id">
                    <li><button type="button" dusk="search-member" x-on:click="from(person)" class="flex min-h-10 w-full cursor-pointer items-center gap-2 rounded-lg px-3 text-start text-sm hover:bg-zinc-100 dark:text-white dark:hover:bg-zinc-800">
                        <img x-show="person.avatar" x-bind:src="person.avatar || ''" alt="" class="size-7 rounded-full object-cover">
                        <span class="truncate" x-text="person.name"></span>
                    </button></li>
                </template>
            </ul>
        </div>

        {{-- The events are heard here, outside the calendar, so that `$root` in their handlers is the search. --}}
        <div x-show="calendar" x-cloak dusk="search-calendar" class="mt-2 flex justify-center"
            x-on:wc-calendar-month="showMonth($event.detail.month)" x-on:wc-calendar-pick="goTo($event.detail.date)">
            <x-wirechat::calendar x-effect="sync({ month, picked: date, days, max: today })" />
        </div>
    </div>
    <div x-cloak x-show="open && listed" dusk="search-results" class="wc-gradient-surface absolute inset-x-0 top-full max-h-[50vh] overflow-y-auto border-b border-zinc-200 bg-white p-1 wc-shadow-raised dark:border-zinc-700 dark:bg-zinc-900">
        <p x-show="searched && !items.length" class="p-3 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::chat.search.none') }}</p>
        <template x-for="(item, index) in items" :key="item.id"><x-wirechat::search-result /></template>
        <button type="button" x-show="more" x-on:click="loadMore()" class="min-h-10 w-full cursor-pointer text-sm font-semibold text-primary-600 dark:text-primary-400"><x-wirechat::glyph name="down" />{{ __('wirechat::chat.search.more') }}</button>
    </div>
</div>
