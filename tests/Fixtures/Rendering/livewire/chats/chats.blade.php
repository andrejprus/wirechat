<div>
    @island(name: 'list-header', always: true)
        @include('wirechat::livewire.chats.partials.header')
    @endisland
    {{-- Standalone cost probe. This additional output is not part of the list UI. --}}
    @island(name: 'pending-count', always: true)
        @if($this->panel()->hasMessageRequests())
            <span>{{ $this->pendingMessageRequestsCount() }}</span>
        @endif
    @endisland
    @island(name: 'conversation-results', always: true)
        @if ($this->conversations->isNotEmpty())
            @include('wirechat::livewire.chats.partials.list', ['conversations' => $this->conversations])
        @else
            <p>{{ __('wirechat::chats.labels.no_conversations_found') }}</p>
        @endif
        @includeWhen($canLoadMore, 'wirechat::livewire.chats.partials.load-more-button')
    @endisland
    <livewire:wirechat.chats.drawer :panel="$this->panel" wire:key="chats-drawer" />
</div>
