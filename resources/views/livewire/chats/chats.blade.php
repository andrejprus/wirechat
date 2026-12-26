<div
    x-data="{
        selectedConversationId: @js($selectedConversationId),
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
            const source = event.target?.closest?.('[data-wc-widget]');
            if (source && source !== this.$root.closest('[data-wc-widget]')) return;

            const panel = event.detail?.arguments?.panel ?? event.detail?.panel;
            if (panel && panel !== this.$wire.panel) return;
            if (id !== null && !['number', 'string'].includes(typeof id)) return;

            this.selectedConversationId = id;
            this.$wire.selectedConversationId = id;
        },

        scrollToConversation(attempts = 10, delay = 400) {
            clearTimeout(this.scrollTimer);
            if (this.selectedConversationId == null) return;

            this.scrollTimer = setTimeout(() => {
                const container = this.$refs.chatList;
                const row = container?.querySelector('#' + CSS.escape('conversation-' + this.selectedConversationId));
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


    @includeWhen($createChatAction || $chatsSearch || $redirectToHomeAction || ! empty($heading) || $this->panel()->hasSettings(), 'wirechat::livewire.chats.partials.header')

    <main x-ref="chatList"
          @scroll.self.debounce="loadMoreIfNeeded($el)"
          id="wirechat-chats-scrollable-container"
          wire:navigate:scroll
        class=" overflow-y-auto py-1.5  scrollbar-thumb-zinc-400/70 dark:scrollbar-thumb-zinc-700 scrollbar-track-transparent grow  h-full relative " style="contain:content">

        @includeWhen($chatsSearch, 'wirechat::livewire.chats.partials.loading-indicator')

        @if (count($conversations) > 0)
            @include('wirechat::livewire.chats.partials.list')
        @elseif (! $canLoadMore)
            <div class="flex h-full min-h-40 w-full flex-col items-center justify-center gap-3 px-6 py-8 text-center" dusk="chats-empty-state">
                <x-wirechat::icons.messages-plus class="size-8 text-zinc-300 dark:text-zinc-600" />
                <p class="max-w-64 text-sm font-normal leading-5 text-zinc-500 dark:text-zinc-400">{{ trim((string) ($search ?? '')) !== '' ? __('wirechat::chats.labels.no_conversations_found') : __('wirechat::chats.labels.no_conversations_yet') }}</p>
            </div>
        @endif

        @includeWhen($canLoadMore, 'wirechat::livewire.chats.partials.load-more-button')
    </main>

    <livewire:wirechat.chats.drawer :panel="$this->panel" wire:key="chats-drawer" />

    <x-wirechat::live :config="$this->liveUpdatesConfig()" />
</div>
