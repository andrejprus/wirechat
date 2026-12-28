{{-- Opens the emoji picker from the composer of a new message and of an edit. --}}
<div class="flex shrink-0 items-center">
    <x-wirechat::button variant="plain" wire:loading.attr="disabled" dusk="{{ $dusk }}" aria-label="{{ __('wirechat::chat.accessibility.emoji') }}" aria-expanded="false" x-bind:aria-expanded="openEmojiPicker.toString()"
        x-on:keydown.escape.stop="openEmojiPicker=false"
        x-on:click="toggleEmojiPicker()" data-emoji-button
        class="wc-compose-action cursor-pointer hover:scale-105 transition-transform disabled:cursor-progress rounded-full p-px">
        <x-wirechat::icons.emoji-face x-bind:style="openEmojiPicker && { color: 'var(--wc-brand-primary)' }"
            class="w-7 h-7 text-gray-600 dark:text-gray-300 stroke-[1.3] dark:stroke-[1.2]" />
    </x-wirechat::button>
</div>
