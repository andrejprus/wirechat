<ul wire:key="conversation-list" wire:loading.delay.remove wire:target="search" class="empty:hidden px-2 grid grid-cols-1 w-full gap-0.5">
    @include($wirechatRowsView ?? 'wirechat::livewire.chats.partials.rows')
</ul>
