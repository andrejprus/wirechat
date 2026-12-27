<section wire:key="conversation-newer" wire:loading.remove wire:target="search" class="relative my-3 flex w-full items-center justify-center">
    <x-wirechat::button variant="plain" wire:loading.class="opacity-0" wire:target="loadNewer" wire:loading.attr="disabled"
        dusk="loadNewerButton" @click="$data.loadPreviousPage ? loadPreviousPage() : $wire.loadNewer()"
        class="text-sm dark:text-white disabled:hover:cursor-not-allowed hover:text-gray-700 transition-colors dark:hover:text-gray-400">
        <x-wirechat::glyph name="up" />
        @lang('wirechat::chats.labels.load_more')
    </x-wirechat::button>

    <div wire:loading wire:target="loadNewer" class="absolute">
        <x-wirechat::loading-spin />
    </div>
</section>
