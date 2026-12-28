{{-- Search of this chat. It talks to the search route and never re-renders the chat. --}}
<div x-data="wirechatSearch" wire:ignore data-url="{{ $searchUrl }}" data-conversation="{{ $conversation->getKey() }}"
    data-counter="{{ __('wirechat::chat.search.counter') }}" data-none="{{ __('wirechat::chat.search.none') }}" data-results="{{ __('wirechat::search.results') }}"
    x-on:wc-search-open.window="requested($event)" x-on:wc-calendar.window="dated($event)" x-on:keydown.escape.stop.prevent="escape()"
    x-on:active-chat-drawer-component-changed.camel.window="listed = false"
    x-bind:class="{ 'z-[55]': open && listed }" class="relative z-20">
    <div x-cloak x-show="open" dusk="search-bar" data-wc-search-bar class="wc-fade-in wc-gradient-surface border-b border-zinc-200 bg-white px-2 py-2 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex items-center gap-1">
            <x-wirechat::search.field :label="__('wirechat::chat.search.title')" :placeholder="__('wirechat::chat.search.placeholder')" :clear="true"
                x-ref="input" x-model="q" x-on:input="typed()" x-on:keydown.enter.prevent="enter()" x-on:keydown.down.prevent="arrow(1)" x-on:keydown.up.prevent="arrow(-1)" dusk="search-input" />
            <x-wirechat::shared.icon-button glyph="calendar" :label="__('wirechat::chat.search.calendar')" x-on:click="toggleCalendar()" x-bind:aria-expanded="calendar.toString()" dusk="search-calendar-button" />
            <x-wirechat::shared.icon-button glyph="x" :label="__('wirechat::chat.search.close')" x-on:click="close()" dusk="search-close" />
        </div>
        <div x-show="!calendar" class="mt-1 flex flex-wrap items-center gap-1">
            @if ($conversation->isGroup())
                <x-wirechat::search.chip glyph="user" dusk="search-from" x-on:click="pickSender()" x-bind:aria-expanded="picking.toString()" class="max-w-40">
                    <span class="truncate" data-label="{{ __('wirechat::chat.search.from') }}" x-text="sender ? $el.dataset.label + ': ' + sender.name : $el.dataset.label">{{ __('wirechat::chat.search.from') }}</span>
                </x-wirechat::search.chip>
            @endif
            <x-wirechat::search.chip glyph="x" x-show="since || until" x-cloak dusk="search-date-chip" x-on:click="clearDates()" aria-label="{{ __('wirechat::chat.calendar.clear') }}"><span x-text="dateText()"></span></x-wirechat::search.chip>
            <span dusk="search-counter" role="status" class="min-w-16 flex-1 truncate px-1 text-xs tabular-nums text-zinc-600 dark:text-zinc-400" x-text="counter"></span>
            <x-wirechat::shared.icon-button glyph="up" :label="__('wirechat::chat.search.older')" x-on:click="step(1)" x-bind:disabled="index + 1 >= (total ?? items.length)" dusk="search-older" class="disabled:opacity-40" />
            <x-wirechat::shared.icon-button glyph="down" :label="__('wirechat::chat.search.newer')" x-on:click="step(-1)" x-bind:disabled="index <= 0" dusk="search-newer" class="disabled:opacity-40" />
            <x-wirechat::shared.icon-button glyph="list" :label="__('wirechat::chat.search.list')" x-show="searched" x-on:click="listed = !listed" x-bind:aria-pressed="listed.toString()" dusk="search-list-toggle" class="aria-pressed:bg-zinc-100 dark:aria-pressed:bg-zinc-800" />
        </div>
        <x-wirechat::search-types x-show="!calendar" />

        <div x-show="picking" x-cloak class="mt-1">
            <x-wirechat::search.field :label="__('wirechat::chat.search.members')" x-ref="member" x-model="member" x-on:input.debounce.250ms="findSenders()" dusk="search-member-input" />
            <ul class="mt-1 max-h-48 overflow-y-auto">
                <li x-show="sender">
                    <x-wirechat::button variant="subtle" x-on:click="from(null)" class="min-h-11 w-full justify-start!" icon="users">
                        {{ __('wirechat::chat.search.anyone') }}
                    </x-wirechat::button>
                </li>
                <template x-for="person in senders" :key="person.id">
                    <li>
                        <x-wirechat::button variant="subtle" x-on:click="from(person)" dusk="search-member" class="min-h-11 w-full justify-start! gap-2!">
                            <x-wirechat::search.avatar size="size-8" ::src="person.avatar || null" />
                            <span class="min-w-0 truncate" dir="auto" x-text="person.name"></span>
                        </x-wirechat::button>
                    </li>
                </template>
            </ul>
        </div>

        <div x-show="calendar" x-cloak dusk="search-calendar" data-wc-search-calendar class="wc-popup origin-top overscroll-contain max-h-[min(65dvh,var(--wc-calendar-room,65dvh))] overflow-y-auto">
            <x-wirechat::search.dates x-on:wc-calendar-pick="goTo($event.detail.date)" />
        </div>
    </div>
    <div x-cloak x-show="open && listed && !calendar && !picking" dusk="search-results" class="wc-fade-in wc-gradient-surface absolute inset-x-0 top-full max-h-[min(55dvh,var(--wc-results-room,55dvh))] overflow-y-auto overscroll-contain border-b border-zinc-200 bg-white wc-shadow-raised dark:border-zinc-700 dark:bg-zinc-900">
        <x-wirechat::search.results />
    </div>
</div>
