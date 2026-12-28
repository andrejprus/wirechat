<section wire:key="conversation-newer" wire:loading.remove wire:target="search" class="relative flex w-full items-center justify-center">
    <x-wirechat::load-more dusk="loadNewerButton" action="loadNewer" page="autoLoadPrevious"
        :progress="implode(':', $this->windowStart ?? [])" />
</section>
