import { onMessageChanged, onMessagesRemoved, widgetOwner } from './actions';
import { component, type Stop } from './alpine';
import { disposer } from './disposer';
import { pauseOthers } from './media';
import { addLayer } from './layers';
import { openPopup } from './popups';
import { ask } from './request';
import { showMessage } from './search';

interface ViewerConfig {
    url: string;
    conversation: string;
    position: string;
}

interface Item {
    id: number;
    messageId: number | undefined;
    captionMessageId?: number | null;
    video: boolean;
    src: string;
    name: string;
    duration?: number | null;
    sender: string;
    time: string;
    caption: string | null;
    tags?: string[];
}

interface Page {
    items: Item[];
    earlier: boolean;
    later: boolean;
    total: number;
    offset: number;
}

/** Photos and videos of the chat in a dialog that covers the window. */
export function wirechatMediaViewer(config: ViewerConfig) {
    const stops = disposer();
    let active: AbortController | undefined;
    let player: HTMLVideoElement | undefined;
    let loading = false;
    let layer: Stop | undefined;
    let menuLayer: Stop | undefined;
    let menuAt: { left?: string; top?: string } = {};
    const withdrawn = new Set<number>();
    // Changes that arrived while a page was on its way, which may predate them.
    const changed = new Set<number>();
    const unavailable = (item: Item) => (item.messageId != null && withdrawn.has(item.messageId))
        || (item.captionMessageId != null && withdrawn.has(item.captionMessageId));
    let swipe: { x: number; y: number } | null = null;

    function release() {
        active?.abort();
        active = undefined;
        withdrawn.clear();
        changed.clear();
        loading = false;
        swipe = null;
        if (player) {
            player.pause();
            player.removeAttribute('src');
            player.load();
            player = undefined;
        }
    }

    const fetchPage = (from: number, direction: 'before' | 'after' | null, signal: AbortSignal) =>
        ask<Page>(config.url, { from, direction }, signal);

    return component<unknown, { $refs: { dialog: HTMLDialogElement; video: HTMLVideoElement } }>()({
        items: [] as Item[],
        index: 0,
        offset: 0,
        total: 0,
        earlier: false,
        later: false,
        failed: false,
        menu: null as { x: number; y: number } | null,

        init() {
            const chat = this.$el.parentElement;
            if (!chat || stops.size) return;
            const open = (event: Event) => {
                if (!(event.target instanceof Element)) return;
                const trigger = event.target.closest<HTMLElement>('[data-wc-view], [data-wc-view-src]');
                if (!trigger) return;
                if (event instanceof KeyboardEvent) {
                    // Real buttons already click on Enter and Space.
                    if ((event.key !== 'Enter' && event.key !== ' ') || trigger.tagName === 'BUTTON') return;
                }
                event.preventDefault();
                if (trigger.dataset.wcViewSrc) {
                    const message = trigger.closest<HTMLElement>('[data-message-id]')?.dataset.messageId;
                    this.openSingle(trigger.dataset.wcViewSrc, trigger.dataset.wcViewKind !== 'photo', message ? Number(message) : undefined);
                } else this.open(Number(trigger.dataset.wcView));
            };
            // The dialog is ignored during morphs. Discard its private cache if
            // this chat loses a message, including during an in-flight page read.
            stops.add(onMessagesRemoved(chat, (ids) => {
                if (!active) return;
                for (const id of ids) withdrawn.add(id);
                if (this.items.some(unavailable)) this.close();
                else if (this.items.length && !loading) withdrawn.clear();
            }));
            // Nor would it see that somebody edited a caption.
            stops.add(onMessageChanged(chat, (id) => {
                if (!active) return;
                if (loading || !this.items.length) changed.add(id);
                this.refreshCaption(id);
            }));
            // The info panel of this chat stands outside it.
            stops.on<CustomEvent<{ conversation: string | number; id: number }>>(window, 'wc-view-media', ({ detail }) => {
                if (String(detail.conversation) === config.conversation) this.open(Number(detail.id));
            });
            stops.on(chat, 'click', open);
            stops.on(chat, 'keydown', open);
            // No browser menu on any photo or video of the chat: messages show their own.
            stops.on(chat, 'contextmenu', (event) => {
                if (event.target instanceof Element && event.target.closest('img, video, [data-wc-media], [data-wc-quote], [data-wc-view], [data-wc-view-src]')
                    && !event.target.closest('input, textarea')) event.preventDefault();
            });
        },

        showInChat() {
            const message = this.items[this.index]?.messageId;
            if (message == null) return;
            this.close();
            // The viewer may have been opened from a dialog above the info panel: close them all.
            window.Livewire.dispatch('closeChatDrawer', { force: true, widgetId: widgetOwner(this.$el) });
            showMessage(config.conversation, message);
        },
        canShowInChat(): boolean {
            return this.items[this.index]?.messageId != null;
        },

        destroy() {
            stops.dispose();
            this.close();
        },

        show() {
            release();
            active = new AbortController();
            player = this.$refs.video;
            pauseOthers(player);
            if (!this.$refs.dialog.open) this.$refs.dialog.showModal();
            // A window over the chat hides the rest from screen readers. The viewer above it is not the rest.
            for (let element: Element | null = this.$el; element; element = element.parentElement) element.removeAttribute('aria-hidden');
            layer ??= addLayer(this.$el, () => {
                layer = undefined;
                this.close();
            });
            return active.signal;
        },

        /** A video message or a file not yet sent stands alone. */
        openSingle(src: string, video = true, messageId?: number) {
            this.items = [{ id: 0, messageId, video, src, name: '', sender: '', time: '', caption: null }];
            this.index = this.offset = this.total = 0;
            this.earlier = this.later = this.failed = false;
            this.show();
            this.load();
        },

        async open(id: number) {
            this.items = [];
            this.index = this.offset = this.total = 0;
            this.earlier = this.later = this.failed = false;
            const signal = this.show();
            try {
                const page = await fetchPage(id, null, signal);
                if (signal.aborted) return;
                if (page.items.some(unavailable)) return this.close();
                withdrawn.clear();
                this.items = page.items;
                this.index = Math.max(0, page.items.findIndex(item => item.id === id));
                this.offset = page.offset;
                this.total = page.total;
                this.earlier = page.earlier;
                this.later = page.later;
                this.load();
                this.catchUp();
                this.extend();
            } catch {
                if (!signal.aborted) this.failed = true;
            }
        },

        /** Fetches further files before the end of what is here is reached. */
        async extend() {
            const direction = this.earlier && this.index < 2 ? 'before'
                : this.later && this.index > this.items.length - 3 ? 'after' : null;
            const edge = direction === 'before' ? this.items[0] : this.items[this.items.length - 1];
            if (!direction || !edge || loading || !active) return;
            const { signal } = active;
            loading = true;
            try {
                const page = await fetchPage(edge.id, direction, signal);
                if (signal.aborted) return;
                if (page.items.some(unavailable)) return this.close();
                withdrawn.clear();
                if (direction === 'before') {
                    this.items = [...page.items, ...this.items];
                    this.index += page.items.length;
                    this.offset = page.offset;
                    this.earlier = page.earlier;
                } else {
                    this.items = [...this.items, ...page.items];
                    this.later = page.later;
                }
                this.total = page.total;
                this.catchUp();
            } catch {
                // What is loaded stays usable; the next move asks again.
            } finally {
                if (!signal.aborted) loading = false;
            }
        },

        catchUp() {
            const ids = [...changed];
            changed.clear();
            for (const id of ids) this.refreshCaption(id);
        },

        /** Reads the words under a file again. The file itself stays as it is, and plays on. */
        async refreshCaption(id: number) {
            const shown = this.items.find(item => item.captionMessageId === id);
            if (!shown || !active) return;
            const { signal } = active;
            try {
                const page = await fetchPage(shown.id, null, signal);
                if (signal.aborted) return;
                for (const fresh of page.items) {
                    const held = this.items.find(item => item.id === fresh.id);
                    if (held) Object.assign(held, { caption: fresh.caption, captionMessageId: fresh.captionMessageId, tags: fresh.tags });
                }
            } catch {
                // The words shown stay; reopening the viewer reads them again.
            }
        },

        item() {
            return this.items[this.index];
        },

        load() {
            const video = this.$refs.video;
            const item = this.item();
            this.failed = false;
            video.pause();
            if (item?.video) {
                video.src = item.src;
                video.load();
                // Autoplay may be refused: the controls are there.
                video.play().catch(() => {});
            } else {
                video.removeAttribute('src');
                video.load();
            }
        },

        move(step: number) {
            const index = this.index + step;
            if (index < 0 || index >= this.items.length) return;
            this.index = index;
            this.load();
            this.extend();
        },

        previous() {
            this.move(-1);
        },

        next() {
            this.move(1);
        },

        hasPrevious() {
            return this.index > 0;
        },

        hasNext() {
            return this.index < this.items.length - 1;
        },

        key(event: KeyboardEvent) {
            // The arrows of a slider move the slider.
            if (event.target instanceof HTMLInputElement) return;
            if (event.key === 'ArrowLeft') this.previous();
            else if (event.key === 'ArrowRight') this.next();
            else return;
            event.preventDefault();
        },

        swipeStart(event: PointerEvent) {
            // A drag on the bar of the player belongs to its sliders.
            const onControls = event.target instanceof Element && event.target.closest('.wc-controls-bar') !== null;
            swipe = event.pointerType === 'mouse' || onControls ? null : { x: event.clientX, y: event.clientY };
        },

        swipeEnd(event: PointerEvent) {
            if (!swipe) return;
            const x = event.clientX - swipe.x;
            const y = event.clientY - swipe.y;
            swipe = null;
            if (Math.abs(x) > 50 && Math.abs(x) > Math.abs(y) * 1.5) this.move(x > 0 ? -1 : 1);
            else if (y > 90 && y > Math.abs(x) * 1.5) this.close();
        },

        openMenu(event: MouseEvent) {
            event.preventDefault();
            // Without a download the menu would only close, which the viewer's button does.
            if (!this.$root.querySelector('.wc-viewer-menu')) return;
            openPopup(() => this.hideMenu());
            this.menu = { x: Math.min(event.clientX, window.innerWidth - 200), y: Math.min(event.clientY, window.innerHeight - 110) };
            // The phone's Back closes the menu before the viewer.
            menuLayer ??= addLayer(this.$el, () => this.hideMenu());
        },

        hideMenu() {
            menuLayer?.();
            menuLayer = undefined;
            this.menu = null;
        },

        /** A closing menu stays where it was while it fades out. */
        menuStyle() {
            if (this.menu) menuAt = { left: `${this.menu.x}px`, top: `${this.menu.y}px` };
            return menuAt;
        },

        close() {
            this.$refs.dialog?.close();
            // Removing the owning component can also remove its queued close listener.
            this.closed();
        },

        closed() {
            if (!active || this.$refs.dialog?.open) return;
            release();
            layer?.();
            layer = undefined;
            this.hideMenu();
            this.items = [];
            this.index = 0;
        },

        showsPhoto() {
            const item = this.item();
            return Boolean(item && !item.video);
        },

        showsVideo() {
            return Boolean(this.item()?.video);
        },

        photo() {
            const item = this.item();
            return item && !item.video ? item.src : null;
        },

        src() {
            return this.item()?.src ?? null;
        },

        name() {
            return this.item()?.name ?? '';
        },

        sender() {
            return this.item()?.sender ?? '';
        },

        time() {
            return this.item()?.time ?? '';
        },

        caption() {
            return this.item()?.caption ?? '';
        },

        tags() {
            return (this.item()?.tags ?? []).map(name => `@${name}`).join(' ');
        },

        position() {
            return this.total > 1
                ? config.position.replace(':current', String(this.offset + this.index + 1)).replace(':total', String(this.total))
                : '';
        },
    });
}
