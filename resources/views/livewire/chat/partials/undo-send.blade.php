{{-- Announce the initial wait and cancellation once. The ticking label is visual only. --}}
<div wire:ignore class="contents">
    <span role="status" aria-atomic="true" x-text="undoAnnouncement" class="sr-only"></span>
    <div x-cloak x-show="undoSecondsLeft > 0" data-wc-undo-send
        data-pending="{{ __('wirechat::chat.undo_send.pending') }}"
        data-cancelled="{{ __('wirechat::chat.undo_send.cancelled') }}"
        x-bind:style="undoDuration"
        class="relative flex w-full min-w-0 items-center gap-1 overflow-hidden rounded-xl bg-zinc-100 ps-3 text-sm text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
        <span class="flex min-w-0 flex-1 items-center gap-2 text-start tabular-nums" aria-hidden="true">
            <x-wirechat::icons.sending-clock class="size-4 shrink-0" />
            <span class="wrap-anywhere" x-text="undoLabel()"></span>
        </span>
        <x-wirechat::button variant="plain" dusk="undo-send" x-on:mousedown.prevent x-on:click="undoSend()"
            class="min-h-11 min-w-11 cursor-pointer rounded-lg px-2 font-semibold text-primary-700 hover:underline focus-visible:outline-2 focus-visible:-outline-offset-2 dark:text-primary-300">
            {{ __('wirechat::chat.undo_send.cancel') }}
        </x-wirechat::button>
        <x-wirechat::button variant="icon" dusk="send-now" x-on:mousedown.prevent x-on:click="sendNow()"
            aria-label="{{ __('wirechat::chat.undo_send.now') }}" title="{{ __('wirechat::chat.undo_send.now') }}"
            class="focus-visible:ring-inset">
            <x-wirechat::icons.send-arrow class="size-5 rtl:-scale-x-100" aria-hidden="true" />
        </x-wirechat::button>
    </div>
</div>
