<ul wire:key="conversation-list" wire:loading.delay.long.remove wire:target="search" class="empty:hidden px-2 grid grid-cols-1 w-full gap-0.5">
    {{-- Older roots can pass a local subset. Only the results template selects the paging frame. --}}
    @include($wirechatRowsView ?? 'wirechat::livewire.chats.partials.rows')
</ul>
