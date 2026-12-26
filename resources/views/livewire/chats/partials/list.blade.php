<ul wire:loading.delay.long.remove wire:target="search" class="empty:hidden px-2 grid grid-cols-1 w-full gap-0.5">
    {{-- Its own island, so that paging can append rows to the list. --}}
    @island(name: 'conversation-rows', always: true)
        @include('wirechat::livewire.chats.partials.rows', $this->conversationRowsData($appendPage ?? false))
    @endisland
</ul>
