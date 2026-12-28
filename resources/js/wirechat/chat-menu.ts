import { focusInPlace, containingWidget } from './dom';
import { widgetOwner } from './actions';
import { component, type Id } from './alpine';
import { positionMessageMenu } from './message-menu';
import { openPopup } from './popups';
import { addLayer } from './layers';
import { markMenuTarget } from './menu-target';

interface MenuList { id: number; icon: string; name: string; depth: number; in: boolean }

interface ChatMenuWire {
    selectedConversationId: Id | null;
    chatMenu(id: string): Promise<{ actions: string[]; lists: MenuList[] } | null>;
    toggleChatList(id: string, list: number): Promise<void>;
    markChatRead(id: string): Promise<void>;
    markChatUnread(id: string): Promise<void>;
    muteChat(id: string, duration: string): Promise<void>;
    unmuteChat(id: string): Promise<void>;
    archiveChat(id: string): Promise<void>;
    unarchiveChat(id: string): Promise<void>;
    dismissChatReply(id: string): Promise<void>;
    clearChat(id: string): Promise<void>;
    deleteChat(id: string): Promise<void>;
    leaveChat(id: string): Promise<void>;
    lockChat(id: string): Promise<void>;
}

/** Keeps the browser's own menu: typing, links and selected text. */
export function keepsNativeMenu(target: Element, selection: Selection | null): boolean {
    if (target.closest('input, textarea, select, [contenteditable=""], [contenteditable="true"]')) return true;
    if (target.closest('a[href]') && !target.closest('[data-wc-chat]')) return true;
    return !!selection && !selection.isCollapsed && selection.containsNode(target, true);
}

export const headerOf = (id: string, within: ParentNode) =>
    within.querySelector<HTMLElement>(`[data-wc-chat-header="${CSS.escape(id)}"]`);

// Opening a chat from the list replaces the list itself, so the wait for the
// chat's header belongs to the page, not to one component.
let waiting = 0;

/** The chats list owns one menu for its rows and for the header and background of the open chat. */
export function wirechatChatMenu() {
    let stopPosition: (() => void) | undefined;
    let popup: (() => void) | undefined;
    let layer: (() => void) | undefined;
    let opener: HTMLElement | null = null;
    let wanted = 0;
    let listening: AbortController | undefined;
    let press: AbortController | undefined;
    let held = false;
    let unmark: (() => void) | undefined;

    return component<ChatMenuWire>()({
        chat: null as string | null,
        actions: [] as string[],
        lists: [] as MenuList[],
        confirming: null as string | null,
        busy: false,

        init() {
            listening = new AbortController();
            const options = { signal: listening.signal };
            // In the capture phase nothing is prevented yet, so the decision waits for the bubble phase.
            window.addEventListener('contextmenu', event => this.requested(event), options);
            window.addEventListener('keydown', event => this.shortcut(event), options);
            window.addEventListener('pointerdown', event => this.pressed(event), { ...options, capture: true });
            // The mouse events that end a long press must not open the chat: a
            // navigating link is followed on press and release, not only on click.
            for (const name of ['mousedown', 'mouseup', 'click'] as const) {
                window.addEventListener(name, event => {
                    if (held) {
                        event.preventDefault();
                        event.stopImmediatePropagation();
                    }
                    if (name === 'click') held = false;
                }, { ...options, capture: true });
            }
            document.addEventListener('livewire:navigate', () => this.close(false), options);
        },

        destroy() {
            // An answer still on its way must not open a menu for a list that left.
            wanted++;
            this.close(false);
            listening?.abort();
            press?.abort();
        },

        /** Whether the element belongs to the widget, or the page, of this list. */
        owns(target: Element) {
            return containingWidget(target) === containingWidget(this.$root);
        },

        list() {
            return this.$root.closest<HTMLElement>('[data-wc-presence-scope]');
        },

        requested(event: MouseEvent) {
            const target = event.target;
            if (!(target instanceof Element)) return;
            // A long press on an open menu, this one or another, offers nothing: a tall
            // message menu covers the finger before the browser reports the press.
            if (this.menu()?.contains(target) || target.closest('[data-wc-context-open], .wc-dropdown-panel, .wc-viewer-menu')) {
                return event.preventDefault();
            }
            if (!target.closest('[data-wc-presence-scope], [data-wc-chat-header]') || !this.owns(target)) return;
            // Messages and media have opened their own menu already.
            if (event.defaultPrevented || keepsNativeMenu(target, window.getSelection())) return;
            event.preventDefault();
            if (held) return;

            const row = target.closest<HTMLElement>('[data-wc-chat], [data-wc-chat-header]');
            if (row?.dataset.wcChat) return this.open(row.dataset.wcChat!, event.clientX, event.clientY, row);

            // The header and the empty background of the open chat offer its menu.
            const surface = target.closest('[data-wc-chat-header], [data-wc-chat-body]');
            const id = surface?.closest('[data-wc-chat-root]')?.querySelector<HTMLElement>('[data-wc-chat-header]')?.dataset.wcChatHeader;
            if (id) this.open(id, event.clientX, event.clientY, row);
        },

        shortcut(event: KeyboardEvent) {
            if (event.key !== 'ContextMenu' && !(event.key === 'F10' && event.shiftKey)) return;
            const row = event.target instanceof Element ? event.target.closest<HTMLElement>('[data-wc-chat]') : null;
            if (!row || !this.owns(row)) return;
            event.preventDefault();
            const box = row.getBoundingClientRect();
            this.open(row.dataset.wcChat!, box.left + 48, box.top + box.height / 2, row);
        },

        /** A finger held on a row; a mouse has its own button for this. */
        pressed(event: PointerEvent) {
            press?.abort();
            held = false;
            if (event.pointerType === 'mouse' || !event.isPrimary || !(event.target instanceof Element)) return;
            const row = event.target.closest<HTMLElement>('[data-wc-chat]');
            if (!row || !this.owns(row)) return;
            const { clientX: x, clientY: y } = event;
            press = new AbortController();
            const options = { signal: press.signal, capture: true, passive: true };
            // Late enough that a tap or the start of a scroll does not flash the row.
            const feedback = setTimeout(() => { row.dataset.wcPressing = ''; }, 100);
            const release = () => {
                clearTimeout(feedback);
                delete row.dataset.wcPressing;
            };
            const timer = setTimeout(() => {
                release();
                held = true;
                this.open(row.dataset.wcChat!, x, y, row);
            }, 470);
            const stop = () => {
                clearTimeout(timer);
                press?.abort();
            };
            press.signal.addEventListener('abort', () => {
                clearTimeout(timer);
                release();
            });
            window.addEventListener('pointermove', move => {
                if (Math.hypot(move.clientX - x, move.clientY - y) > 10) stop();
            }, options);
            for (const name of ['pointerup', 'pointercancel', 'scroll']) window.addEventListener(name, stop, options);
        },

        menu(): HTMLElement | null {
            return document.querySelector<HTMLElement>(`[data-wc-chat-menu="${this.$root.dataset.wcChatMenuOwner}"]`);
        },

        /** The row or the header the menu was opened on, also after it was drawn anew. */
        mark(id: string, target: HTMLElement | null) {
            unmark?.();
            unmark = undefined;
            if (!target) return;
            const name = target.matches('[data-wc-chat]') ? 'data-wc-chat' : 'data-wc-chat-header';
            const scope = name === 'data-wc-chat' ? this.list() : containingWidget(this.$root) ?? document;
            unmark = markMenuTarget(() => scope?.querySelector(`[${name}="${CSS.escape(id)}"]`));
        },

        async open(id: string, x: number, y: number, target: HTMLElement | null) {
            const request = ++wanted;
            // Shown at once, while the menu is still on its way.
            this.mark(id, target);
            // A failed request has its own notice: there is just no menu.
            const answer = await this.$wire.chatMenu(id).catch(() => null);
            // A menu of one entry is no menu: a click on the row already opens the chat.
            if (request !== wanted) return;
            if (!answer || answer.actions.filter(action => action !== 'mentions').length < 2) return this.mark(id, null);
            this.close(false);
            opener = target?.matches('[data-wc-chat]') ? target : null;
            this.mark(id, target);
            this.chat = id;
            this.actions = answer.actions;
            this.lists = answer.lists;
            this.confirming = null;
            popup = openPopup(() => this.close(false));
            // The phone's Back closes the menu before it leaves the chat.
            layer = addLayer(this.$root, () => this.close(false));
            this.$nextTick(() => {
                const menu = this.menu();
                if (!menu || this.chat !== id) return;
                menu.style.display = 'block';
                stopPosition = positionMessageMenu(menu, x, y, () => this.close(false), event => {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    this.close();
                });
                this.focusItem(0);
            });
        },

        close(restore = true) {
            const menu = this.menu();
            stopPosition?.();
            popup?.();
            layer?.();
            this.mark('', null);
            stopPosition = popup = layer = undefined;
            if (menu) menu.style.display = 'none';
            if (restore && this.chat !== null) focusInPlace(opener);
            // What it shows stays while it fades out; open() resets it.
            this.chat = null;
        },

        items(): HTMLElement[] {
            return Array.from(this.menu()?.querySelectorAll<HTMLElement>('button') ?? []).filter(item => item.offsetParent !== null || item.getClientRects().length > 0);
        },

        focusItem(index: number) {
            const items = this.items();
            focusInPlace(items[(index + items.length) % items.length]);
        },

        walk(event: KeyboardEvent) {
            const at = this.items().indexOf(document.activeElement as HTMLElement);
            const next = { ArrowDown: at + 1, ArrowUp: at < 0 ? -1 : at - 1, Home: 0, End: -1 }[event.key];
            if (next !== undefined) {
                event.preventDefault();
                this.focusItem(next);
            } else if (event.key === 'Tab') {
                event.preventDefault();
                this.close();
            }
        },

        /** The menu stays open, so that several lists can be ticked. */
        async toggleList(list: MenuList) {
            const id = this.chat;
            if (id === null || this.busy) return;
            this.busy = true;
            try {
                await this.$wire.toggleChatList(id, list.id);
                list.in = !list.in;
            } finally {
                this.busy = false;
            }
        },

        has(action: string) {
            return this.actions.includes(action);
        },

        /** Destructive actions ask once more, inside the menu. */
        ask(action: string) {
            this.confirming = action;
            this.$nextTick(() => this.focusItem(0));
        },

        async run(action: string, duration = '') {
            const id = this.chat;
            if (id === null || this.busy) return;
            this.close(action === 'read' || action === 'unread' || action === 'mute' || action === 'unmute' || action === 'archive' || action === 'unarchive');
            if (action === 'open') return this.openChat(id);
            if (action === 'search' || action === 'info') return this.inChat(id, action);
            if (action === 'pin') return this.openPin(id);
            this.busy = true;
            try {
                if (action === 'read') await this.$wire.markChatRead(id);
                if (action === 'unread') await this.$wire.markChatUnread(id);
                if (action === 'mute') await this.$wire.muteChat(id, duration);
                if (action === 'unmute') await this.$wire.unmuteChat(id);
                if (action === 'archive') await this.$wire.archiveChat(id);
                if (action === 'unarchive') await this.$wire.unarchiveChat(id);
                if (action === 'noreply') await this.$wire.dismissChatReply(id);
                if (action === 'clear') await this.$wire.clearChat(id);
                if (action === 'delete') await this.$wire.deleteChat(id);
                if (action === 'leave') await this.$wire.leaveChat(id);
                if (action === 'lock') await this.$wire.lockChat(id);
            } finally {
                this.busy = false;
            }
        },

        openPin(id: string) {
            const { panel, widget } = this.$root.dataset;
            window.Livewire.dispatch('openWirechatModal', {
                component: 'wirechat.chat.lock-settings',
                arguments: { conversation: id, widget: widget === '1', panel },
                modalAttributes: { widgetId: widgetOwner(this.$root) },
            });
        },

        openChat(id: string) {
            this.list()?.querySelector<HTMLElement>(`[data-wc-chat="${CSS.escape(id)}"]`)?.click();
        },

        /** Search and info belong to the chat, so it is opened first if need be. */
        inChat(id: string, action: 'search' | 'info') {
            const scope = containingWidget(this.$root) ?? document;
            const press = () => {
                const button = headerOf(id, scope)?.querySelector<HTMLElement>(`[data-wc-header-${action}]`);
                button?.click();
                return !!button;
            };
            if (press()) return;
            this.openChat(id);
            const until = performance.now() + 5000;
            const look = () => {
                // The header appears before its components listen: give them one more frame.
                if (headerOf(id, scope)) waiting = requestAnimationFrame(() => { waiting = requestAnimationFrame(press); });
                else if (performance.now() < until) waiting = requestAnimationFrame(look);
            };
            cancelAnimationFrame(waiting);
            waiting = requestAnimationFrame(look);
        },
    });
}
