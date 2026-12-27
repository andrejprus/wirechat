<section wire:loading.remove wire:target="search" class="relative my-3 flex w-full items-center justify-center">
    <x-wirechat::button variant="plain" wire:loading.class="opacity-0" wire:target="loadMore" wire:loading.attr="disabled"
        dusk="loadMoreButton" @click="$data.loadNextPage ? loadNextPage() : $wire.loadMore()"
        class="  text-sm dark:text-white disabled:hover:cursor-not-allowed hover:text-gray-700 transition-colors dark:hover:text-gray-400">
        <x-wirechat::glyph name="down" />
        @lang('wirechat::chats.labels.load_more')
    </x-wirechat::button>

    <div wire:loading wire:target="loadMore" class="absolute">
        <x-wirechat::loading-spin />
    </div>
</section>
