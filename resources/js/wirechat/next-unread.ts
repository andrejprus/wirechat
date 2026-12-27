import { component } from './alpine';
import { disposer } from './disposer';

interface Wire {
    $el: HTMLElement;
    canLoadNewer: boolean;
    openNextUnread(): Promise<void>;
}

/** How far a finger must pull past the end before letting go opens the next chat. */
const threshold = 90;

/**
 * Pull past the latest message to the next unread chat. Only a drag that starts
 * at the very end counts, so that scrolling down to the end never opens anything.
 * The listeners are passive: scrolling is untouched.
 */
export function wirechatNextUnread() {
    const stops = disposer();
    let start: { x: number; y: number } | undefined;

    return component<Wire>()({
        pulled: 0,
        init() {
            const list = this.$wire.$el.querySelector<HTMLElement>('[data-wc-chat-body]');
            if (!list) return;
            const atEnd = () => !this.$wire.canLoadNewer && list.clientHeight > 0
                && list.scrollHeight - list.clientHeight - list.scrollTop <= 1;
            const cancel = () => {
                start = undefined;
                this.pulled = 0;
            };
            const begin = (event: TouchEvent) => {
                cancel();
                const touch = event.touches[0];
                if (event.touches.length === 1 && touch && atEnd()) start = { x: touch.clientX, y: touch.clientY };
            };
            const move = (event: TouchEvent) => {
                const touch = event.touches[0];
                if (!start || !touch) return;
                const up = start.y - touch.clientY;
                if (event.touches.length !== 1 || !atEnd() || Math.abs(touch.clientX - start.x) > Math.max(24, up)) return cancel();
                this.pulled = Math.max(0, up - 10);
            };
            const end = () => {
                const open = start !== undefined && this.ready() && atEnd();
                cancel();
                if (open) void this.$wire.openNextUnread();
            };
            const passive = { passive: true };
            stops.on(list, 'touchstart', begin, passive);
            stops.on(list, 'touchmove', move, passive);
            stops.on(list, 'touchend', end, passive);
            stops.on(list, 'touchcancel', cancel, passive);
        },
        destroy() {
            stops.dispose();
        },
        ready() {
            return this.pulled >= threshold;
        },
        progress() {
            return Math.min(1, this.pulled / threshold);
        },
    });
}
