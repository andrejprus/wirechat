import { component, type Stop } from './alpine';

interface Wire {
    $el: HTMLElement;
    canLoadNewer: boolean;
    unreadBelow: number;
    showLatest(): Promise<void>;
    $hook?(name: 'morphed', callback: Stop): Stop;
}

/** Scrolled further than this from the end, the button is offered. */
const distance = 80;

export function wirechatScrollLatest() {
    let list: HTMLElement | null = null;
    let sizes: ResizeObserver | undefined;
    let stopMorph: Stop | undefined;
    let update: Stop | undefined;

    return component<Wire>()({
        away: false,
        busy: false,
        init() {
            list = this.$wire.$el.querySelector<HTMLElement>('[data-wc-chat-body]');
            if (!list) return;
            update = () => {
                // A hidden widget has no geometry; keep what was last seen.
                if (list?.clientHeight) this.away = list.scrollHeight - list.clientHeight - list.scrollTop > distance;
            };
            list.addEventListener('scroll', update, { passive: true });
            if ('ResizeObserver' in window) {
                sizes = new ResizeObserver(update);
                sizes.observe(list);
            }
            stopMorph = this.$wire.$hook?.('morphed', () => this.$nextTick(() => update?.()));
        },
        destroy() {
            if (update) list?.removeEventListener('scroll', update);
            sizes?.disconnect();
            stopMorph?.();
        },
        shown() {
            return this.away || this.$wire.canLoadNewer;
        },
        badge() {
            return this.$wire.unreadBelow > 99 ? '99+' : String(this.$wire.unreadBelow);
        },
        label(button: HTMLElement) {
            const count = this.$wire.unreadBelow;
            return (count > 0 ? button.dataset.newLabel?.replace(':count', String(count)) : button.dataset.label) ?? '';
        },
        async go() {
            if (this.busy) return;
            // The history takes the focus: the button is about to disappear.
            list?.focus({ preventScroll: true });
            if (!this.$wire.canLoadNewer) {
                this.$wire.$el.dispatchEvent(new CustomEvent('scroll-bottom', { bubbles: true }));
                return;
            }
            this.busy = true;
            try {
                await this.$wire.showLatest();
            } finally {
                this.busy = false;
            }
        },
    });
}
