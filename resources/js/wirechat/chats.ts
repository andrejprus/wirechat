import { containingWidget, conversationRow } from './dom';
import { watchChanges } from './changes';
import { component, type ChatEvent, type Id } from './alpine';
import { panelAccess, type AccessWire } from './access';
import { disposer } from './disposer';
import { paintDrafts } from './draft';
import { fadeNewRows } from './fade';
import { scrollBehavior } from './scroll';

interface Chats extends AccessWire {
    selectedConversationId: Id | null;
    canLoadMore: boolean;
    conversationIds: Id[];
    windowStart: unknown[] | null;
    waitingDue: number | null;
    search: string | null;
    loadMore(): Promise<void>;
    loadNewer(): Promise<void>;
    refreshLoadedChats(): Promise<void>;
    refreshComponent(event: { is_request: boolean }): Promise<void>;
}

/** How often the list asks for news on a panel without broadcasting. */
const checkEvery = 8000;

/** Where the rows in view sit, so a changed list can be put back under the reader. */
interface Anchor {
    rows: [string, number][];
    search: string | null;
}

/** How far each list was scrolled when its page was left. A page change renders the list anew, from the top. */
const leftAt = new Map<string, number>();

// Back and Forward bring a page up as it was left, without asking the server.
let fromHistory = false;
if (typeof document !== 'undefined') {
    document.addEventListener('livewire:navigate', event => {
        fromHistory = (event as CustomEvent<{ history: boolean }>).detail.history;
    });
}

export function wirechatChats(pendingId: Id | null, inviteToken: string | null, panel: string, widget: boolean) {
    const stops = disposer();
    let scrollTimer: number | undefined;
    let inviteTimer: number | undefined;
    let conversationTimer: number | undefined;
    let waitingTimer: number | undefined;
    // When the list was last asked to judge again, so a clock that runs ahead cannot make it ask at once, for ever.
    let waitingAsked = 0;
    let loadingMore = false;
    let pendingSearches = 0;
    // Visible row offsets change on every scroll and are only used during a morph.
    let anchor: Anchor | null = null;

    return component<Chats>()({
        ...panelAccess(),
        get selectedConversationId(): Id | null { return this.$wire.selectedConversationId },
        set selectedConversationId(id: Id | null) { this.$wire.selectedConversationId = id },

        init() {
            const { wcPresenceScope: scope, wcDraftLabel: label } = this.$el.dataset ?? {};
            if (scope && label) stops.add(paintDrafts(this.$el, scope, label));
            // Only a root without broadcasting says where to ask. The answer is read as a notification is.
            stops.add(watchChanges(this.$el, checkEvery, () => this.$wire.refreshComponent({ is_request: false })));
            this.keepScrollPosition();
            stops.add(fadeNewRows(this.$el, 'li'));
            if (pendingId != null) {
                conversationTimer = setTimeout(() => {
                    this.$dispatch('open-chat', { conversation: pendingId });
                    this.scrollToConversation();
                }, 250);
            }
            if (inviteToken) {
                inviteTimer = setTimeout(() => {
                    window.Livewire.dispatch('openWirechatModal', {
                        component: 'wirechat.chat.group.join.lobby',
                        modalAttributes: { widgetId: containingWidget(this.$el)?.getAttribute('wire:id') },
                        arguments: { token: inviteToken, panel, widget },
                    });
                }, 250);
            }
            this.scrollToConversation();
            this.awaitReplies();
            this.$watch('$wire.waitingDue', () => this.awaitReplies());
            if (typeof document !== 'undefined') stops.on(document, 'visibilitychange', () => this.awaitReplies());
            // What was sent or received since the page was left is not in that copy.
            if (fromHistory) this.$wire.refreshLoadedChats();
        },

        destroy() {
            stops.dispose();
            clearTimeout(scrollTimer);
            clearTimeout(inviteTimer);
            clearTimeout(conversationTimer);
            clearTimeout(waitingTimer);
        },

        /** Reads the list again once the next chat has waited long enough for a reply. */
        awaitReplies() {
            clearTimeout(waitingTimer);
            const due = this.$wire.waitingDue;
            if (!due) return;

            const wait = Math.max(due * 1000 - Date.now() + 1000, waitingAsked + 60_000 - Date.now(), 0);
            waitingTimer = window.setTimeout(() => {
                // A hidden page asks when it is shown again.
                if (document.hidden) return;
                // A long wait is slept through in hours, without asking the server.
                if (Date.now() < due * 1000) return this.awaitReplies();
                waitingAsked = Date.now();
                // Asked again while the server still names the same moment.
                void this.$wire.refreshLoadedChats().finally(() => this.awaitReplies());
            }, Math.min(wait, 3_600_000));
        },

        selectConversation(event: ChatEvent, id: Id | null) {
            const widget = containingWidget(this.$root);
            const source = event.target instanceof Element ? containingWidget(event.target) : null;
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

        /** Rows come and go around the reader: keep the ones in view where they are. */
        keepScrollPosition() {
            const container = this.$refs.chatList;
            if (!container) return;

            const left = leftAt.get(container.id);
            if (left) {
                // Right after the swap the new page may not be laid out yet, and nothing can scroll.
                let frame: number | undefined;
                const putBack = (frames: number) => {
                    if (container.clientHeight) container.scrollTop = left;
                    else if (frames) frame = requestAnimationFrame(() => putBack(frames - 1));
                };
                putBack(30);
                stops.add(() => {
                    if (frame !== undefined) cancelAnimationFrame(frame);
                });
            }
            if (typeof document !== 'undefined') {
                stops.on(document, 'livewire:navigating', () => {
                    // A list hidden beside an open chat on a phone has no position to tell.
                    if (container.clientHeight) leftAt.set(container.id, container.scrollTop);
                });
            }

            const capture = () => this.captureAnchor();
            // A reader who scrolls has taken over from a pending jump to the selected chat.
            const takeOver = () => clearTimeout(scrollTimer);
            // A scroll queued between typing and the response can pair the
            // new query with the old rows. Reset after the actual search morph.
            stops.add(this.$wire.interceptMessage(({ onSend, onSuccess, onFinish }) => {
                onSend(({ payload }) => {
                    if (!Object.hasOwn(payload.updates, 'search')) return;
                    pendingSearches++;
                    takeOver();
                    onFinish(() => { pendingSearches--; });
                    onSuccess(({ onMorphed }) => onMorphed(() => {
                        anchor = null;
                        if (container.isConnected) container.scrollTop = 0;
                    }));
                });
            }));
            const observer = new MutationObserver(() => this.restoreAnchor());
            observer.observe(container, { childList: true, subtree: true });
            stops.add(() => observer.disconnect());
            stops.on(container, 'scroll', capture, { passive: true });
            stops.on(container, 'wheel', takeOver, { passive: true });
            stops.on(container, 'touchstart', takeOver, { passive: true });
        },

        captureAnchor() {
            const container = this.$refs.chatList;
            anchor = null;
            // At the top of the newest rows the list should show what arrives.
            if (!container || (container.scrollTop <= 1 && this.$wire.windowStart == null)) return;

            const box = container.getBoundingClientRect();
            const rows: [string, number][] = [];
            for (const row of container.querySelectorAll<HTMLElement>('ul > li[id]')) {
                const at = row.getBoundingClientRect();
                if (at.top >= box.bottom) break;
                if (at.bottom > box.top) rows.push([row.id, at.top - box.top]);
            }
            anchor = { rows, search: this.$wire.search };
        },

        restoreAnchor() {
            const container = this.$refs.chatList;
            if (!container || !anchor) return;
            if ((anchor.search ?? '') !== (this.$wire.search ?? '')) {
                // A shorter result set clamps the old position to its bottom.
                // A queued scroll would then fetch a second page without input.
                anchor = null;
                container.scrollTop = 0;
                return;
            }

            const top = container.getBoundingClientRect().top;
            const moved: number[] = [];
            for (const [id, offset] of anchor.rows) {
                const row = container.querySelector('#' + CSS.escape(id));
                if (row) moved.push(row.getBoundingClientRect().top - top - offset);
            }
            if (!moved.length) return;

            // The median ignores a row that itself jumped to another place.
            moved.sort((a, b) => a - b);
            const shift = moved[Math.floor(moved.length / 2)]!;
            if (Math.abs(shift) >= 1) container.scrollTop += shift;
            this.captureAnchor();
        },

        scrollToConversation(attempts = 10, delay = 400) {
            clearTimeout(scrollTimer);
            if (this.selectedConversationId == null) return;

            scrollTimer = setTimeout(() => {
                const container = this.$refs.chatList;
                if (!container || this.selectedConversationId == null) return;
                const row = conversationRow(container, this.selectedConversationId);
                if (!row) {
                    if (attempts > 0) this.scrollToConversation(attempts - 1, 200);
                    return;
                }

                const box = row.getBoundingClientRect();
                const top = box.top - container.getBoundingClientRect().top + container.scrollTop;
                // A row already in view stays where it is.
                if (top >= container.scrollTop && top + box.height <= container.scrollTop + container.clientHeight) return;
                container.scrollTo({ top: top - (container.clientHeight - box.height) / 2, behavior: scrollBehavior() });
            }, delay);
        },

        loadMoreIfNeeded(container: HTMLElement) {
            if (!container.clientHeight) return;
            if (container.scrollTop <= 1 && this.$wire.windowStart != null) return this.loadPreviousPage();
            // A pending scroll event can fire after filtering has shortened the list.
            if (container.scrollTop <= 0) return;
            if (container.scrollTop + container.clientHeight < container.scrollHeight - 1) return;
            return this.loadNextPage();
        },

        overflows(): boolean {
            const list = this.$refs.chatList;
            return !!list && list.scrollHeight > list.clientHeight + 1;
        },

        // For the ends of the list. Past its window a list that does not overflow
        // shows both ends at once, and they would undo each other for ever.
        autoLoadNext() {
            // 60 is the server's window: a page past it drops the newest rows.
            const full = this.$wire.windowStart != null || (this.$wire.conversationIds?.length ?? 0) + 10 > 60;
            if (full && !this.overflows()) return false;
            return this.loadNextPage();
        },

        autoLoadPrevious() {
            return this.overflows() ? this.loadPreviousPage() : false;
        },

        loadNextPage() {
            return this.loadPage(this.$wire.canLoadMore, () => this.$wire.loadMore());
        },

        loadPreviousPage() {
            return this.loadPage(this.$wire.windowStart != null, () => this.$wire.loadNewer());
        },

        async loadPage(available: boolean, load: () => Promise<void>) {
            if (loadingMore || pendingSearches || !available) return false;

            loadingMore = true;
            try {
                this.captureAnchor();
                await load();
                return true;
            } finally {
                loadingMore = false;
            }
        },
    });
}
