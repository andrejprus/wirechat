<div class="wc-gradient-surface flex h-[calc(100vh_-_10rem)] max-h-[calc(100dvh-4rem)] flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white sm:h-[520px] dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
    <header class="border-b border-zinc-200 p-2 dark:border-zinc-700">
        <div class="flex items-center gap-2 pb-2">
            <x-wirechat::actions.close-modal>
                <x-wirechat::button variant="plain" aria-label="{{ __('wirechat::chat.accessibility.back') }}" class="grid size-10 place-items-center rounded-full text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800">
                    <x-wirechat::glyph name="x" bare class="size-5" stroke="1.5" />
                </x-wirechat::button>
            </x-wirechat::actions.close-modal>
            <h3 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="text-sm font-semibold">
                {{ __('wirechat::chat.actions.forward.heading', ['count' => $count]) }}
            </h3>
        </div>
        <x-wirechat::search-input :label="__('wirechat::chat.actions.forward.search')" class="w-full p-2" />
    </header>

    <div wire:loading.delay wire:target="search" class="w-full"><x-wirechat::skeleton shape="rows" :count="4" /></div>
    <ul wire:loading.delay.remove wire:target="search" class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-2">
        @if ($targets->isEmpty())
            <li>
                @if ($ownAccountSearched)
                    <x-wirechat::empty-state icon="user" dusk="own_account_search">{{ __('wirechat::search.own_account') }}</x-wirechat::empty-state>
                @else
                    <x-wirechat::empty-state icon="users" dusk="people_search_empty" :title="__('wirechat::lists.none_found')" :hint="__('wirechat::search.people_hint')" />
                @endif
            </li>
        @endif
        @foreach ($targets as $key => $target)
            <li wire:key="forward-{{ md5($key) }}">
                <x-wirechat::button variant="plain" wire:click="toggle({{ json_encode($key) }})" dusk="forward-target" aria-pressed="{{ isset($selected[$key]) ? 'true' : 'false' }}"
                    class="flex w-full min-w-0 cursor-pointer items-center gap-3 rounded-lg p-2 text-start hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-zinc-800">
                    <x-wirechat::avatar :group="$target['group']" :src="$target['avatar']" class="h-10 w-10 shrink-0" />
                    <span class="min-w-0 flex-1 truncate">{{ $target['name'] }}</span>
                    <span class="shrink-0" aria-hidden="true"><x-wirechat::selection-mark :selected="isset($selected[$key])" /></span>
                </x-wirechat::button>
            </li>
        @endforeach
    </ul>

    <footer class="border-t border-zinc-200 p-3 dark:border-zinc-700">
        @if ($selected)
            <p class="mb-1 truncate text-xs text-zinc-500 dark:text-zinc-400" dusk="forward-selected">{{ collect($selected)->pluck('name')->implode(', ') }}</p>
        @endif
        <div class="flex flex-wrap gap-x-4 text-sm">
            <x-wirechat::label class="flex min-h-11 cursor-pointer items-center gap-2">
                <x-wirechat::checkbox wire:model="hideName" dusk="forward-hide-name" />
                {{ __('wirechat::chat.actions.forward.hide_name') }}
            </x-wirechat::label>
            <x-wirechat::label class="flex min-h-11 cursor-pointer items-center gap-2">
                <x-wirechat::checkbox wire:model="hideCaptions" dusk="forward-hide-captions" />
                {{ __('wirechat::chat.actions.forward.hide_captions') }}
            </x-wirechat::label>
        </div>
        <div class="mt-1 flex gap-2">
            <x-wirechat::input type="text" wire:model="comment" wire:keydown.enter="send" dusk="forward-comment" maxlength="{{ $this->panel()->getMaxMessageLength() }}"
                aria-label="{{ __('wirechat::chat.actions.forward.comment') }}" placeholder="{{ __('wirechat::chat.actions.forward.comment') }}"
                class="min-h-11 min-w-0 flex-1 rounded-lg border border-zinc-200 bg-white text-base text-zinc-900 focus:border-primary-500 focus:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white" />
            <x-wirechat::button variant="plain" wire:click="send" wire:loading.attr="disabled" wire:target="send" dusk="forward-send" :disabled="$selected === []"
                class="wc-gradient min-h-11 shrink-0 cursor-pointer rounded-lg bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700 disabled:cursor-not-allowed disabled:opacity-50" icon="send" :icon-mirror="true">
                {{ __('wirechat::chat.actions.forward.send') }}
            </x-wirechat::button>
        </div>
    </footer>
</div>
