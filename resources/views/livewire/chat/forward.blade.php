<div class="wc-gradient-surface flex h-[calc(100vh_-_10rem)] flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white sm:h-[520px] dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
    <header class="border-b border-zinc-200 p-2 dark:border-zinc-700">
        <div class="flex items-center gap-2 pb-2">
            <x-wirechat::actions.close-modal>
                <button type="button" aria-label="{{ __('wirechat::chat.accessibility.back') }}" class="grid size-10 place-items-center rounded-full text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800">
                    <svg aria-hidden="true" class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </x-wirechat::actions.close-modal>
            <h3 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="text-sm font-semibold">
                {{ __('wirechat::chat.actions.forward.heading', ['count' => $count]) }}
            </h3>
        </div>
        <x-wirechat::search-input :label="__('wirechat::chat.actions.forward.search')" class="w-full p-2" />
    </header>

    <ul class="min-h-0 flex-1 overflow-y-auto p-2">
        @foreach ($targets as $key => $target)
            <li wire:key="forward-{{ md5($key) }}">
                <button type="button" wire:click="toggle(@js($key))" dusk="forward-target" aria-pressed="{{ isset($selected[$key]) ? 'true' : 'false' }}"
                    class="flex w-full min-w-0 cursor-pointer items-center gap-3 rounded-lg p-2 text-start hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-zinc-800">
                    <x-wirechat::avatar src="{{ $target['avatar'] }}" class="h-10 w-10 shrink-0" />
                    <span class="min-w-0 flex-1 truncate">{{ $target['name'] }}</span>
                    <span class="shrink-0" aria-hidden="true"><x-wirechat::selection-mark :selected="isset($selected[$key])" /></span>
                </button>
            </li>
        @endforeach
    </ul>

    <footer class="border-t border-zinc-200 p-3 dark:border-zinc-700">
        @if ($selected)
            <p class="mb-1 truncate text-xs text-zinc-500 dark:text-zinc-400" dusk="forward-selected">{{ collect($selected)->pluck('name')->implode(', ') }}</p>
        @endif
        <div class="flex flex-wrap gap-x-4 text-sm">
            <label class="flex min-h-11 cursor-pointer items-center gap-2">
                <input type="checkbox" wire:model="hideName" dusk="forward-hide-name" class="size-5 rounded accent-primary-500">
                {{ __('wirechat::chat.actions.forward.hide_name') }}
            </label>
            <label class="flex min-h-11 cursor-pointer items-center gap-2">
                <input type="checkbox" wire:model="hideCaptions" dusk="forward-hide-captions" class="size-5 rounded accent-primary-500">
                {{ __('wirechat::chat.actions.forward.hide_captions') }}
            </label>
        </div>
        <div class="mt-1 flex gap-2">
            <input type="text" wire:model="comment" wire:keydown.enter="send" dusk="forward-comment" maxlength="{{ $this->panel()->getMaxMessageLength() }}"
                aria-label="{{ __('wirechat::chat.actions.forward.comment') }}" placeholder="{{ __('wirechat::chat.actions.forward.comment') }}"
                class="min-h-11 min-w-0 flex-1 rounded-lg border border-zinc-200 bg-white text-base text-zinc-900 focus:border-primary-500 focus:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
            <button type="button" wire:click="send" wire:loading.attr="disabled" wire:target="send" dusk="forward-send" @disabled($selected === [])
                class="wc-gradient min-h-11 shrink-0 cursor-pointer rounded-lg bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700 disabled:cursor-not-allowed disabled:opacity-50">
                <x-wirechat::glyph name="send" :mirror="true" />
                {{ __('wirechat::chat.actions.forward.send') }}
            </button>
        </div>
    </footer>
</div>
