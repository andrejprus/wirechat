<div
    x-data="{
        accessDenied: false,
        get selectedConversationId() { return this.$wire.selectedConversationId },
        set selectedConversationId(id) { this.$wire.selectedConversationId = id },
        scrollTimer: null,
        inviteTimer: null,
        conversationTimer: null,
        loadingMore: false,

        destroy() {
            clearTimeout(this.scrollTimer);
            clearTimeout(this.inviteTimer);
            clearTimeout(this.conversationTimer);
        },

        selectConversation(event, id) {
            const widget = this.$root.closest('[data-wc-widget]');
            const source = event.target?.closest?.('[data-wc-widget]');
            if (source && source !== widget) return;

            const widgetId = event.detail?.arguments?.widgetId;
            if (widgetId && widgetId !== widget?.getAttribute('wire:id')) return;
            const panel = event.detail?.arguments?.panel ?? event.detail?.panel;
            if (panel && panel !== this.$wire.panel) return;
            if (id !== null && !['number', 'string'].includes(typeof id)) return;

            // A delayed close for a previous conversation must leave the new one selected.
            if (id === null && event.detail?.conversation != null
                && String(event.detail.conversation) !== String(this.selectedConversationId)) return;

            this.selectedConversationId = id;
        },

        scrollToConversation(attempts = 10, delay = 400) {
            clearTimeout(this.scrollTimer);
            if (this.selectedConversationId == null) return;

            this.scrollTimer = setTimeout(() => {
                const container = this.$refs.chatList;
                const key = CSS.escape('conversation-' + this.selectedConversationId);
                const row = container?.querySelector('#' + key + ', [data-wc-row=' + key + ']');
                if (!row) {
                    if (attempts > 0) this.scrollToConversation(attempts - 1, 200);
                    return;
                }

                const box = row.getBoundingClientRect();
                const top = box.top - container.getBoundingClientRect().top + container.scrollTop;
                container.scrollTo({ top: top - (container.clientHeight - box.height) / 2, behavior: 'smooth' });
            }, delay);
        },

        async loadMoreIfNeeded(container) {
            if (this.loadingMore || !this.$wire.canLoadMore) return;
            if (container.scrollTop + container.clientHeight < container.scrollHeight - 1) return;

            this.loadingMore = true;
            try {
                await this.$wire.loadMore();
            } finally {
                this.loadingMore = false;
            }
        }
    }"
    @wc-panel-denied.window="if ($event.detail?.panel === $wire.panel && $event.detail?.viewer === $wire.wirechatViewer) accessDenied = true"
    x-show.important="!accessDenied"
    x-on:livewire:navigated.document="scrollToConversation()"
    x-on:open-chat.window="selectConversation($event, $event.detail?.conversation)"
    x-on:chat-opened.window="selectConversation($event, $event.detail?.conversation)"
    x-on:chat-closed.window="selectConversation($event, null)"
    x-init="
        const pendingConversationId = @js($pendingConversationId);
        const pendingInviteToken = @js($pendingInviteToken);
        if (pendingConversationId != null) {
            conversationTimer = setTimeout(() => {
                $dispatch('open-chat', { conversation: pendingConversationId });
                scrollToConversation();
            }, 250);
        }

        if (pendingInviteToken) {
            inviteTimer = setTimeout(() => {
                Livewire.dispatch('openWirechatModal', {
                    component: 'wirechat.chat.group.join.lobby',
                    modalAttributes: { widgetId: $el.closest('[data-wc-widget]')?.getAttribute('wire:id') },
                    arguments: {
                        token: pendingInviteToken,
                        panel: @js($pendingInvitePanel ?? $this->panel),
                        widget: @js($this->widget)
                    }
                });
            }, 250);
        }

        scrollToConversation();
    "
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
