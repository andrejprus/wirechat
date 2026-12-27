import { widgetOwner } from './actions';
import { component, type Stop } from './alpine';
import { pauseOthers } from './media';
import { addLayer } from './layers';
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
    const stops: Stop[] = [];
    let active: AbortController | undefined;
    let player: HTMLVideoElement | undefined;
    let loading = false;
    let layer: Stop | undefined;
    const withdrawn = new Set<number>();
    const unavailable = (item: Item) => (item.messageId != null && withdrawn.has(item.messageId))
        || (item.captionMessageId != null && withdrawn.has(item.captionMessageId));
    let swipe: { x: number; y: number } | null = null;

    function release() {
        active?.abort();
        active = undefined;
        withdrawn.clear();
        loading = false;
        swipe = null;
        if (player) {
            player.pause();
            player.removeAttribute('src');
            player.load();
            player = undefined;
        }
    }

    async function fetchPage(from: number, direction: 'before' | 'after' | null, signal: AbortSignal) {
        const query = new URLSearchParams({ from: String(from), timezone: Intl.DateTimeFormat().resolvedOptions().timeZone });
        if (direction) query.set('direction', direction);
        const response = await fetch(`${config.url}?${query}`, { signal, credentials: 'same-origin', headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error(String(response.status));

        return await response.json() as Page;
    }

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
            if (!chat || stops.length) return;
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
            const remove = (event: Event) => {
                if (!active || event.target !== chat) return;
                const ids = (event as CustomEvent<{ ids: number[] }>).detail.ids;
                for (const id of ids) withdrawn.add(id);
                if (this.items.some(unavailable)) this.close();
                else if (this.items.length && !loading) withdrawn.clear();
            };
            chat.addEventListener('wc-messages-removed', remove);
            stops.push(() => chat.removeEventListener('wc-messages-removed', remove));
            // The info panel of this chat stands outside it.
            const view = (event: Event) => {
                const { conversation, id } = (event as CustomEvent<{ conversation: string | number; id: number }>).detail;
                if (String(conversation) === config.conversation) this.open(Number(id));
            };
            window.addEventListener('wc-view-media', view);
            stops.push(() => window.removeEventListener('wc-view-media', view));
            chat.addEventListener('click', open);
            chat.addEventListener('keydown', open);
            stops.push(() => chat.removeEventListener('click', open), () => chat.removeEventListener('keydown', open));
            // No browser menu on any photo or video of the chat: messages show their own.
            const noBrowserMenu = (event: Event) => {
                if (event.target instanceof Element && event.target.closest('img, video, [data-wc-media], [data-wc-quote], [data-wc-view], [data-wc-view-src]')
                    && !event.target.closest('input, textarea')) event.preventDefault();
            };
            chat.addEventListener('contextmenu', noBrowserMenu);
            stops.push(() => chat.removeEventListener('contextmenu', noBrowserMenu));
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
            stops.splice(0).forEach(stop => stop());
            this.close();
        },

        show() {
            release();
            active = new AbortController();
            player = this.$refs.video;
            pauseOthers(player);
            if (!this.$refs.dialog.open) this.$refs.dialog.showModal();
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
            } catch {
                // What is loaded stays usable; the next move asks again.
            } finally {
                if (!signal.aborted) loading = false;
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
            this.menu = { x: Math.min(event.clientX, window.innerWidth - 200), y: Math.min(event.clientY, window.innerHeight - 110) };
        },

        hideMenu() {
            this.menu = null;
        },

        menuStyle() {
            return this.menu ? { left: `${this.menu.x}px`, top: `${this.menu.y}px` } : {};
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
            this.menu = null;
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

        position() {
            return this.total > 1
                ? config.position.replace(':current', String(this.offset + this.index + 1)).replace(':total', String(this.total))
                : '';
        },
    });
}
