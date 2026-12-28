<div
    data-wc-presence-scope="{{ $this->panel()->getId() }}:{{ $this->wirechatViewer }}"
    data-wc-draft-label="{{ __('wirechat::chats.labels.draft') }}"
    x-data="wirechatChats(@js($pendingConversationId), @js($pendingInviteToken), @js($pendingInvitePanel ?? $this->panel), @js($this->widget))"
    @wc-panel-denied.window="onPanelDenied($event)"
    x-show.important="$data.accessDenied === false"
    x-on:livewire:navigated.document="scrollToConversation()"
    x-on:open-chat.window="selectConversation($event, $event.detail?.conversation)"
    x-on:chat-opened.window="selectConversation($event, $event.detail?.conversation)"
    x-on:chat-closed.window="selectConversation($event, null)"
    x-on:wc-profile-updated.window="$wire.$refresh()"
     class="{{ trim('wc-gradient-pane relative flex flex-col bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] transition-all h-full overflow-hidden w-full '.$this->getUiClass()) }}"
     @if($this->getUiStyles()) style="{{ $this->getUiStyles() }}" @endif>

    @include('wirechat::livewire.recheck-access')
    @include('wirechat::livewire.presence')

    @if ($this->panel()->hasMessageSearch())
        @include('wirechat::livewire.chats.partials.message-search', [
            'searchUrl' => route('wirechat.search.'.$this->panel()->getId(), [], false),
            'chatUrl' => $this->panel()->chatUrl('__chat__', false),
            'isWidget' => $this->isWidget(),
        ])
    @endif
    @includeWhen($this->showsListHeader, 'wirechat::livewire.chats.partials.header')
    @includeWhen($this->contactLists->isNotEmpty() || $this->hasArchivedChats || $this->showingArchive(), 'wirechat::livewire.chats.partials.list-chips')
    {{-- Nothing by default. A host can add this view, for example for a reminder above the list. --}}
    @includeIf('wirechat::livewire.chats.partials.notice')

    <div x-ref="chatList"
          @scroll.self.debounce="loadMoreIfNeeded($el)"
          id="{{ $this->wirechatElementId('wirechat-chats-scrollable-container') }}"
          wire:navigate:scroll
        class=" overflow-y-auto overscroll-contain py-1.5  scrollbar-thumb-zinc-400/70 dark:scrollbar-thumb-zinc-700 scrollbar-track-transparent grow  h-full relative " style="contain:content">

        @includeWhen($chatsSearch, 'wirechat::livewire.chats.partials.loading-indicator')

        @island(name: 'conversation-results', always: true)
            @include('wirechat::livewire.chats.partials.results', $this->conversationResults($onlyResults ?? false))
        @endisland
        @includeWhen($canLoadMore && $this->publishedLoadMore, 'wirechat::livewire.chats.partials.load-more-button')
    </div>

    {{-- Nothing by default. A host can add this view, for example to name the signed-in account. --}}
    @includeIf('wirechat::livewire.chats.partials.footer')

    @include('wirechat::livewire.chats.partials.chat-menu')

    <livewire:wirechat.chats.drawer :panel="$this->panel" :embedded="$this->isWidget()" wire:key="chats-drawer" />

    <x-wirechat::live :config="$this->liveUpdatesConfig()" />
</div>
