<div
    x-data="wirechatChats(@js($pendingConversationId), @js($pendingInviteToken), @js($pendingInvitePanel ?? $this->panel), @js($this->widget))"
    @wc-panel-denied.window="onPanelDenied($event)"
    x-show.important="!accessDenied"
    x-on:livewire:navigated.document="scrollToConversation()"
    x-on:open-chat.window="selectConversation($event, $event.detail?.conversation)"
    x-on:chat-opened.window="selectConversation($event, $event.detail?.conversation)"
    x-on:chat-closed.window="selectConversation($event, null)"
     class="{{ trim('relative flex flex-col bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] transition-all h-full overflow-hidden w-full '.$this->getUiClass()) }}"
     @if($this->getUiStyles()) style="{{ $this->getUiStyles() }}" @endif>

    @include('wirechat::livewire.recheck-access')

    @includeWhen($createChatAction || $chatsSearch || $redirectToHomeAction || ! empty($heading) || $this->panel()->hasSettings(), 'wirechat::livewire.chats.partials.header')

    <main x-ref="chatList"
          @scroll.self.debounce="loadMoreIfNeeded($el)"
          id="{{ $this->wirechatElementId('wirechat-chats-scrollable-container') }}"
          wire:navigate:scroll
        class=" overflow-y-auto py-1.5  scrollbar-thumb-zinc-400/70 dark:scrollbar-thumb-zinc-700 scrollbar-track-transparent grow  h-full relative " style="contain:content">

        @includeWhen($chatsSearch, 'wirechat::livewire.chats.partials.loading-indicator')

        @island(name: 'conversation-results', always: true)
            @include('wirechat::livewire.chats.partials.results', $this->conversationResults($onlyResults ?? false))
        @endisland
    </main>

    <livewire:wirechat.chats.drawer :panel="$this->panel" :embedded="$this->isWidget()" wire:key="chats-drawer" />

    <x-wirechat::live :config="$this->liveUpdatesConfig()" />
</div>
