{{-- Outside the history: its rows come and go, the bar and what it keeps must not. --}}
<div data-wc-forward x-data="wirechatForward" wire:ignore.self
    data-conversation="{{ $conversation->id }}" data-panel="{{ $this->panel }}" data-widget="{{ $this->isWidget() ? '1' : '0' }}"
    x-on:wc-forward="forward($event)" x-on:wc-select="select($event)" x-on:wc-picked-deleted="cancel()"
    class="absolute inset-x-0 bottom-0 z-50">
    <div x-cloak x-show="selecting" dusk="selection-bar" role="toolbar"
        class="wc-gradient-surface flex items-center gap-2 sm:gap-3 border-t border-zinc-200 bg-white p-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
        <x-wirechat::button variant="plain" dusk="selection-cancel" x-on:click="cancel()"
            class="min-h-11 cursor-pointer rounded-lg px-3 hover:bg-zinc-100 dark:hover:bg-zinc-800" icon="x">
            <span class="max-sm:sr-only">{{ __('wirechat::chat.actions.forward.cancel') }}</span>
        </x-wirechat::button>
        <p class="min-w-0 flex-1 truncate" aria-live="polite">{{ __('wirechat::chat.actions.forward.selected') }} <span dusk="selection-count" x-text="count"></span></p>
        @if ($this->panel()->hasDeleteMessageActions())
            <x-wirechat::button variant="plain" dusk="selection-delete" x-on:click="deletePicked()" x-bind:disabled="! canDelete"
                class="min-h-11 cursor-pointer rounded-lg px-3 font-semibold text-red-700 hover:bg-red-50 disabled:opacity-50 dark:text-red-400 dark:hover:bg-red-950/40" icon="trash">
                <span class="max-sm:sr-only">{{ __('wirechat::chat.actions.delete_message.label') }}</span>
            </x-wirechat::button>
        @endif
        @if ($this->panel()->hasMessageForwarding())
            <x-wirechat::button variant="plain" dusk="selection-forward" x-on:click="forwardPicked()" x-bind:disabled="! canForward"
                class="wc-gradient min-h-11 cursor-pointer rounded-lg bg-primary-600 px-4 font-semibold text-white hover:bg-primary-700 disabled:opacity-50" icon="forward" :icon-mirror="true">
                <span class="max-sm:sr-only">{{ __('wirechat::chat.actions.forward.label') }}</span>
            </x-wirechat::button>
        @endif
    </div>
</div>
