{{-- Outside the history: its rows come and go, the bar and what it keeps must not. --}}
<div data-wc-forward x-data="wirechatForward" wire:ignore.self
    data-conversation="{{ $conversation->id }}" data-panel="{{ $this->panel }}" data-widget="{{ $this->isWidget() ? '1' : '0' }}"
    x-on:wc-forward="forward($event)" x-on:wc-select="select($event)"
    class="absolute inset-x-0 bottom-0 z-50">
    <div x-cloak x-show="selecting" dusk="selection-bar" role="toolbar"
        class="wc-gradient-surface flex items-center gap-3 border-t border-zinc-200 bg-white p-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
        <x-wirechat::button variant="plain" dusk="selection-cancel" x-on:click="cancel()"
            class="min-h-11 cursor-pointer rounded-lg px-3 hover:bg-zinc-100 dark:hover:bg-zinc-800">
            <x-wirechat::glyph name="x" />
            {{ __('wirechat::chat.actions.forward.cancel') }}
        </x-wirechat::button>
        <p class="min-w-0 flex-1 truncate" aria-live="polite">{{ __('wirechat::chat.actions.forward.selected') }} <span dusk="selection-count" x-text="count"></span></p>
        <x-wirechat::button variant="plain" dusk="selection-forward" x-on:click="forwardPicked()" x-bind:disabled="count === 0"
            class="wc-gradient min-h-11 cursor-pointer rounded-lg bg-primary-600 px-4 font-semibold text-white hover:bg-primary-700 disabled:opacity-50">
            <x-wirechat::glyph name="forward" :mirror="true" />
            {{ __('wirechat::chat.actions.forward.label') }}
        </x-wirechat::button>
    </div>
</div>
