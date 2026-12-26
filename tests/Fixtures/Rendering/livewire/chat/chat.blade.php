<div>
    @island(name: 'chat-header', always: true)
        @include('wirechat::livewire.chat.partials.header')
    @endisland
    @island(name: 'message-history', always: true)
        @include('wirechat::livewire.chat.partials.body', ['isGroup' => $conversation->isGroup(), 'isPrivate' => $conversation->isPrivate()])
    @endisland
    @island(name: 'message-composer', always: true)
        @include('wirechat::livewire.chat.partials.footer')
    @endisland
    <livewire:wirechat.chat.drawer :panel="$this->panel" wire:key="chat-drawer" />
</div>
