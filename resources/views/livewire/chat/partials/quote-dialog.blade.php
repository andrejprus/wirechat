{{-- Selects the part of a message to quote, where the chat itself had nothing selected. --}}
<div x-data="wirechatQuote" x-on:wc-ask-quote="ask($event)" data-wc-quote-dialog wire:key="wc-quote-{{ $conversation->getKey() }}">
    <dialog x-ref="dialog" wire:ignore.self aria-labelledby="{{ $this->wirechatElementId('quote-title') }}" dusk="quote-dialog"
        x-on:close="closed()" x-on:click="closeOnBackdrop($event)" x-on:keydown.escape.stop
        class="m-auto w-[min(28rem,calc(100vw-2rem))] rounded-2xl border border-zinc-200 bg-white p-0 text-start text-zinc-900 wc-shadow-raised backdrop:bg-black/50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100">
        <div class="p-5">
            <h2 id="{{ $this->wirechatElementId('quote-title') }}" class="text-base font-semibold">
                {{ __('wirechat::chat.actions.quote.heading') }}
            </h2>

            <x-wirechat::textarea x-ref="field" wire:ignore readonly rows="6" dusk="quote-text" aria-labelledby="{{ $this->wirechatElementId('quote-title') }}"
                x-on:select="readSelection()" x-on:selectionchange="readSelection()" x-on:mouseup="readSelection()" x-on:keyup="readSelection()" x-on:touchend="readSelection()"
                class="mt-3 block max-h-[50vh] w-full resize-none rounded-lg border border-zinc-200 bg-zinc-50 p-3 text-base text-zinc-900 focus:border-primary-500 focus:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"></x-wirechat::textarea>

            <div class="mt-4 flex justify-end gap-2">
                <x-wirechat::button variant="plain" x-on:click="close()" dusk="quote-cancel"
                    class="min-h-11 rounded-lg px-4 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-700">
                    <x-wirechat::glyph name="x" />
                    {{ __('wirechat::chat.actions.quote.cancel') }}
                </x-wirechat::button>
                <x-wirechat::button variant="plain" x-on:click="confirm()" x-bind:disabled="!selected" dusk="quote-confirm"
                    class="wc-gradient min-h-11 rounded-lg bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700 disabled:opacity-50">
                    <x-wirechat::glyph name="quote" />
                    {{ __('wirechat::chat.actions.quote.confirm') }}
                </x-wirechat::button>
            </div>
        </div>
    </dialog>
</div>
