{{-- Outside the rows: the full set of reactions and who reacted. --}}
<div data-wc-reactions x-data="wirechatReactions" data-quick="{{ $quickReaction }}"
    x-on:wc-react-more="more($event)" x-on:wc-reactors="who($event)" x-on:wc-reacted.window="pop($event)">
    <dialog wire:ignore.self x-ref="picker" dusk="reaction-picker" x-on:close="closed()" x-on:click="closeOnBackdrop($event)" aria-label="{{ __('wirechat::chat.reactions.more') }}"
        class="wc-gradient-surface m-auto w-[min(24rem,calc(100vw-2rem))] rounded-2xl border border-zinc-200 bg-white p-0 text-zinc-900 wc-shadow-raised backdrop:bg-black/50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
        <div class="flex items-center justify-between gap-2 border-b border-zinc-200 p-3 dark:border-zinc-700">
            <h2 class="text-sm font-semibold" x-show="!choosingQuick">{{ __('wirechat::chat.reactions.title') }}</h2>
            <h2 class="text-sm font-semibold" x-show="choosingQuick" x-cloak>{{ __('wirechat::chat.reactions.choose') }}</h2>
            <x-wirechat::button variant="plain" x-on:click="close()" icon="x" class="min-h-10 cursor-pointer rounded-lg px-3 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">{{ __('wirechat::chat.reactions.close') }}</x-wirechat::button>
        </div>
        <div class="wc-reaction-grid grid max-h-[50vh] grid-cols-[repeat(auto-fill,minmax(2.75rem,1fr))] overflow-y-auto p-2">
            @foreach ($reactionEmojis as $emoji)
                <x-wirechat::button variant="plain" data-wc-emoji="{{ $emoji }}" x-on:click="pick($el)"
                    class="grid min-h-11 cursor-pointer place-items-center rounded-lg text-2xl leading-none hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-zinc-800">{{ $emoji }}</x-wirechat::button>
            @endforeach
        </div>
        <div class="flex items-center justify-between gap-2 border-t border-zinc-200 p-3 text-sm dark:border-zinc-700">
            <span>{{ __('wirechat::chat.reactions.quick') }}: <span dusk="quick-reaction" class="text-lg">{{ $quickReaction === '' ? __('wirechat::chat.reactions.off') : $quickReaction }}</span></span>
            <span class="flex gap-1">
                <x-wirechat::button variant="plain" dusk="quick-reaction-change" x-on:click="choosingQuick = !choosingQuick" x-bind:aria-pressed="choosingQuick.toString()" icon="edit"
                    class="min-h-10 cursor-pointer rounded-lg px-3 font-semibold text-primary-600 hover:bg-zinc-100 aria-pressed:bg-zinc-100 dark:text-primary-400 dark:hover:bg-zinc-800 dark:aria-pressed:bg-zinc-800">{{ __('wirechat::chat.reactions.change') }}</x-wirechat::button>
                <x-wirechat::button variant="plain" x-show="choosingQuick" x-cloak data-wc-emoji="" x-on:click="pick($el)" icon="ban"
                    class="min-h-10 cursor-pointer rounded-lg px-3 hover:bg-zinc-100 dark:hover:bg-zinc-800">{{ __('wirechat::chat.reactions.off') }}</x-wirechat::button>
            </span>
        </div>
    </dialog>

    <dialog wire:ignore.self x-ref="reactors" dusk="reactors-dialog" x-on:close="closed()" x-on:click="closeOnBackdrop($event)" aria-label="{{ __('wirechat::chat.reactions.title') }}"
        class="wc-gradient-surface m-auto w-[min(22rem,calc(100vw-2rem))] rounded-2xl border border-zinc-200 bg-white p-0 text-zinc-900 wc-shadow-raised backdrop:bg-black/50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
        <div class="flex items-center justify-between gap-2 border-b border-zinc-200 p-3 dark:border-zinc-700">
            <h2 class="text-sm font-semibold">{{ __('wirechat::chat.reactions.title') }}</h2>
            <x-wirechat::button variant="plain" x-on:click="close()" icon="x" class="min-h-10 cursor-pointer rounded-lg px-3 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">{{ __('wirechat::chat.reactions.close') }}</x-wirechat::button>
        </div>
        <div x-show="loading" class="flex justify-center p-4"><x-wirechat::loading-spin /></div>
        <ul class="max-h-[50vh] overflow-y-auto p-2" wire:ignore>
            <template x-for="(reactor, index) in reactors" :key="index">
                <li dusk="reactor" class="flex min-h-11 items-center gap-3 px-2 py-1">
                    <img x-show="reactor.avatar" x-bind:src="reactor.avatar || ''" alt="" class="size-8 shrink-0 rounded-full object-cover">
                    <span x-show="!reactor.avatar" aria-hidden="true" x-text="reactor.name.slice(0, 1)"
                        class="grid size-8 shrink-0 place-items-center rounded-full bg-zinc-200 text-sm font-semibold uppercase dark:bg-zinc-700"></span>
                    <span class="min-w-0 flex-1 truncate text-sm" x-text="reactor.name"></span>
                    <span class="text-lg" x-text="reactor.emoji"></span>
                </li>
            </template>
        </ul>
    </dialog>
</div>
