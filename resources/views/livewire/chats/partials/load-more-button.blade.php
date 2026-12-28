<section wire:loading.remove wire:target="search" class="relative flex w-full items-center justify-center">
    <x-wirechat::load-more dusk="loadMoreButton" action="loadMore" page="autoLoadNext"
        :progress="count($this->conversationIds).':'.$this->cursorId" />
</section>
