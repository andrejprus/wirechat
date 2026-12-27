{{-- Confirms deleting a message of a private chat, for me or for both. --}}
<div x-data="wirechatDeleteMessage" x-on:wc-ask-delete="ask($event)" data-wc-delete-dialog wire:key="wc-delete-{{ $conversation->getKey() }}">
    <dialog x-ref="dialog" wire:ignore.self aria-labelledby="{{ $this->wirechatElementId('delete-title') }}" dusk="delete-message-dialog"
        x-on:close="closed()" x-on:click="closeOnBackdrop($event)" x-on:keydown.escape.stop
        class="m-auto w-[min(21rem,calc(100vw-2rem))] rounded-2xl border border-zinc-200 bg-white p-0 text-start text-zinc-900 wc-shadow-raised backdrop:bg-black/50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100">
        <div class="p-5">
            <h2 id="{{ $this->wirechatElementId('delete-title') }}" class="text-base font-semibold">
                {{ __('wirechat::chat.actions.delete_message.heading') }}
            </h2>

            <x-wirechat::label x-show="canDeleteForEveryone" class="mt-3 flex min-h-11 cursor-pointer items-center gap-3 text-sm">
                <x-wirechat::input type="checkbox" x-model="forEveryone" dusk="delete-for-everyone-choice" class="size-5 shrink-0 rounded accent-primary-500" />
                <span class="min-w-0 wrap-anywhere">{{ __('wirechat::chat.actions.delete_message.also_for', ['name' => $receiver?->wirechat_name ?? __('wirechat::chat.labels.user')]) }}</span>
            </x-wirechat::label>

            <div class="mt-4 flex justify-end gap-2">
                <x-wirechat::button variant="plain" autofocus x-on:click="close()" dusk="delete-message-cancel"
                    class="min-h-11 rounded-lg px-4 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-700">
                    <x-wirechat::glyph name="x" />
                    {{ __('wirechat::chat.actions.delete_message.cancel') }}
                </x-wirechat::button>
                <x-wirechat::button variant="plain" x-on:click="confirm()" dusk="delete-message-confirm"
                    class="min-h-11 rounded-lg px-4 text-sm font-semibold text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/40">
                    <x-wirechat::glyph name="trash" />
                    {{ __('wirechat::chat.actions.delete_message.confirm') }}
                </x-wirechat::button>
            </div>
        </div>
    </dialog>
</div>
