import { component, type ChatEvent, type Id } from './alpine';
import { panelAccess, type AccessWire } from './access';

interface Chats extends AccessWire {
    selectedConversationId: Id | null;
    canLoadMore: boolean;
    loadMore(): Promise<void>;
}

export function wirechatChats(pendingId: Id | null, inviteToken: string | null, panel: string, widget: boolean) {
    return component<Chats>()({
        ...panelAccess(),
        get selectedConversationId(): Id | null { return this.$wire.selectedConversationId },
        set selectedConversationId(id: Id | null) { this.$wire.selectedConversationId = id },
        scrollTimer: undefined as number | undefined,
        inviteTimer: undefined as number | undefined,
        conversationTimer: undefined as number | undefined,
        loadingMore: false,

        init() {
            if (pendingId != null) {
                this.conversationTimer = setTimeout(() => {
                    this.$dispatch('open-chat', { conversation: pendingId });
                    this.scrollToConversation();
                }, 250);
            }
            if (inviteToken) {
                this.inviteTimer = setTimeout(() => {
                    window.Livewire.dispatch('openWirechatModal', {
                        component: 'wirechat.chat.group.join.lobby',
                        modalAttributes: { widgetId: this.$el.closest('[data-wc-widget]')?.getAttribute('wire:id') },
                        arguments: { token: inviteToken, panel, widget },
                    });
                }, 250);
            }
            this.scrollToConversation();
        },

        destroy() {
            clearTimeout(this.scrollTimer);
            clearTimeout(this.inviteTimer);
            clearTimeout(this.conversationTimer);
        },

        selectConversation(event: ChatEvent, id: Id | null) {
            const widget = this.$root.closest('[data-wc-widget]');
            const source = event.target instanceof Element ? event.target.closest('[data-wc-widget]') : null;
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
                if (!container) return;
                const key = CSS.escape('conversation-' + this.selectedConversationId);
                const row = container.querySelector('#' + key + ', [data-wc-row=' + key + ']');
                if (!row) {
                    if (attempts > 0) this.scrollToConversation(attempts - 1, 200);
                    return;
                }

                const box = row.getBoundingClientRect();
                const top = box.top - container.getBoundingClientRect().top + container.scrollTop;
                container.scrollTo({ top: top - (container.clientHeight - box.height) / 2, behavior: 'smooth' });
            }, delay);
        },

        loadMoreIfNeeded(container: HTMLElement) {
            // A pending scroll event can fire after filtering has shortened the list.
            if (container.scrollTop <= 0 || !container.clientHeight) return;
            if (container.scrollTop + container.clientHeight < container.scrollHeight - 1) return;
            return this.loadNextPage();
        },

        async loadNextPage() {
            if (this.loadingMore || !this.$wire.canLoadMore) return;

            this.loadingMore = true;
            try {
                await this.$wire.loadMore();
            } finally {
                this.loadingMore = false;
            }
        },
    });
}
