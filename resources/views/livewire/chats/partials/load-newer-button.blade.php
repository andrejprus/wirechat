<section wire:key="conversation-newer" wire:loading.remove wire:target="search" class="w-full justify-center flex my-3">
    <button type="button" wire:loading.remove wire:target="loadNewer" wire:loading.attr="disabled"
        dusk="loadNewerButton" @click="$data.loadPreviousPage ? loadPreviousPage() : $wire.loadNewer()"
        class="text-sm dark:text-white disabled:hover:cursor-not-allowed hover:text-gray-700 transition-colors dark:hover:text-gray-400">
        @lang('wirechat::chats.labels.load_more')
    </button>

    <div wire:loading wire:target="loadNewer">
        <x-wirechat::loading-spin />
    </div>
</section>
