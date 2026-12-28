import { component } from './alpine';

interface ToastDetail {
    message?: unknown;
    type?: string;
    title?: string | null;
    detail?: string | null;
    emoji?: string | null;
    /** A later toast of the same key takes the place of the earlier one. */
    key?: string | null;
}

interface Toast {
    id: number;
    key: string;
    type: 'success' | 'info' | 'warning' | 'error';
    title: string;
    message: string;
    detail: string;
    emoji: string;
    duration: number;
    /** What is left of the duration, and when it last started to run. */
    remaining: number;
    since: number;
    /** What had already run when the card was last drawn, for the line that shows the time. */
    gone: number;
    held: boolean;
    leaving: boolean;
    drag: number;
}

/** Most toasts on screen at once; the oldest makes way. */
const STACK = 3;
const DURATION = { success: 4000, info: 4000, warning: 6000, error: 8000 };
/** How far a finger takes a toast before letting go closes it. */
const SWIPE = 64;
const LEAVE = 200;
const STORE = 'wirechat:toasts';

/* Outlives the component, so that wire:navigate does not take a message away. */
let carried: Toast[] = [];
let sequence = 0;

/** What a reload or a redirect left behind, read once. */
function stored(): Toast[] {
    try {
        const value = window.sessionStorage.getItem(STORE);
        window.sessionStorage.removeItem(STORE);
        const list: unknown = value ? JSON.parse(value) : [];
        return Array.isArray(list) ? (list as Toast[]).filter(toast => typeof toast?.message === 'string') : [];
    } catch {
        // Storage can be refused, and then a message is not carried over.
        return [];
    }
}

export function wirechatToast() {
    const timers = new Map<number, number>();
    let keep: (() => void) | undefined;
    let pressed: { id: number; x: number } | null = null;

    return component()({
        toasts: [] as Toast[],
        polite: '',
        assertive: '',

        init() {
            const before = carried.length ? carried : stored();
            carried = [];
            for (const toast of before) this.add({ ...toast, held: false, leaving: false, drag: 0, id: ++sequence });
            keep = () => {
                try {
                    const left = this.live();
                    if (left.length) window.sessionStorage.setItem(STORE, JSON.stringify(left));
                } catch {
                    // As above.
                }
            };
            window.addEventListener('pagehide', keep);
            // Read once: a morph or a visit back must not say it again.
            const flashed = this.$el.dataset.flashed;
            if (flashed) {
                this.$el.removeAttribute('data-flashed');
                this.$nextTick(() => this.announce(JSON.parse(flashed) as ToastDetail));
            }
        },

        /** The toasts still to be read, with the time each has left. */
        live(): Toast[] {
            return this.toasts.filter(toast => !toast.leaving)
                .map(toast => ({ ...toast, remaining: this.left(toast) }));
        },

        left(toast: Toast) {
            return toast.held ? toast.remaining : Math.max(0, toast.remaining - (performance.now() - toast.since));
        },

        announce(detail?: ToastDetail) {
            if (typeof detail?.message !== 'string' || !detail.message) return;
            const named = detail.type === 'danger' ? 'error' : detail.type;
            const type = named === 'success' || named === 'warning' || named === 'error' ? named : 'info';
            const duration = DURATION[type];
            this.add({
                id: ++sequence,
                key: detail.key || type + ':' + detail.message,
                type,
                title: detail.title || '',
                message: detail.message,
                detail: detail.detail || '',
                emoji: detail.emoji || '',
                duration,
                remaining: duration,
                since: 0,
                gone: 0,
                held: false,
                leaving: false,
                drag: 0,
            });
            this.speak([detail.title, detail.message, detail.detail].filter(Boolean).join('. '), type === 'error');
        },

        speak(text: string, urgent: boolean) {
            const region = urgent ? 'assertive' : 'polite';
            this[region] = '';
            // Repeated messages need separate changes in the live region.
            this.$nextTick(() => { this[region] = text; });
        },

        add(toast: Toast) {
            for (const old of this.toasts.filter(item => item.key === toast.key)) this.drop(old.id);
            toast.gone = toast.remaining - toast.duration;
            this.toasts.push(toast);
            const live = this.toasts.filter(item => !item.leaving);
            for (const old of live.slice(0, -STACK)) this.closeToast(old.id);
            this.run(this.find(toast.id)!);
            this.raise();
        },

        find(id: number) {
            return this.toasts.find(toast => toast.id === id);
        },

        run(toast: Toast) {
            toast.held = false;
            toast.since = performance.now();
            window.clearTimeout(timers.get(toast.id));
            timers.set(toast.id, window.setTimeout(() => this.closeToast(toast.id), toast.remaining));
        },

        /** Stops the clock while a pointer or the focus is on the toast. */
        hold(id: number) {
            const toast = this.find(id);
            if (!toast || toast.held || toast.leaving) return;
            toast.remaining = this.left(toast);
            toast.held = true;
            window.clearTimeout(timers.get(id));
        },

        release(id: number, event?: Event) {
            const toast = this.find(id);
            if (!toast || !toast.held || toast.leaving) return;
            const card = event?.currentTarget as HTMLElement | null;
            if (event && card?.contains(document.activeElement)) return;
            this.run(toast);
        },

        /* Only a mouse rests on a toast: a tap is followed by no leaving. */
        enter(id: number, event: PointerEvent) {
            if (event.pointerType === 'mouse') this.hold(id);
        },

        leave(id: number, event: PointerEvent) {
            if (event.pointerType === 'mouse') this.release(id, event);
        },

        press(id: number, event: PointerEvent) {
            if (event.target instanceof Element && event.target.closest('button')) return;
            this.hold(id);
            pressed = { id, x: event.clientX };
        },

        move(event: PointerEvent) {
            const toast = pressed && this.find(pressed.id);
            if (toast) toast.drag = event.clientX - pressed!.x;
        },

        lift(id: number, event: PointerEvent) {
            const toast = this.find(id);
            const swiped = Boolean(toast && Math.abs(toast.drag) > SWIPE);
            pressed = null;
            if (swiped) return this.closeToast(id);
            if (toast) toast.drag = 0;
            // A mouse stays over the toast after a click, a finger does not.
            if (event.pointerType !== 'mouse') this.release(id);
        },

        closeToast(id: number) {
            const toast = this.find(id);
            if (!toast || toast.leaving) return;
            window.clearTimeout(timers.get(id));
            toast.leaving = true;
            timers.set(id, window.setTimeout(() => this.drop(id), LEAVE));
        },

        drop(id: number) {
            window.clearTimeout(timers.get(id));
            timers.delete(id);
            const index = this.toasts.findIndex(toast => toast.id === id);
            if (index >= 0) this.toasts.splice(index, 1);
            if (!this.toasts.length) this.lower();
        },

        /* In the top layer, above every window; opened again when one has opened over it. */
        raise() {
            const stack = this.$refs.stack;
            if (!stack?.showPopover) return;
            const open = stack.matches(':popover-open');
            if (open && !document.querySelector('dialog[open], [popover]:popover-open:not(.wc-toasts)')) return;
            if (open) {
                stack.hidePopover();
                // Drawn anew, so the line starts where the time is.
                for (const toast of this.toasts) toast.gone = this.left(toast) - toast.duration;
            }
            stack.showPopover();
        },

        lower() {
            const stack = this.$refs.stack;
            if (stack?.hidePopover && stack.matches(':popover-open')) stack.hidePopover();
        },

        destroy() {
            carried = this.live();
            for (const timer of timers.values()) window.clearTimeout(timer);
            timers.clear();
            if (keep) window.removeEventListener('pagehide', keep);
        },
    });
}

interface Tooltip {
    tooltipVisible: boolean;
    tooltipPosition: string;
    tooltipText: string;
    tooltipArrow: boolean;
}

export function wirechatTooltip(options: Tooltip) {
    let described: Element | null = null;

    return component()({
        ...options,
        tooltipId: '',
        init() {
            this.tooltipId = this.$id('wc-tooltip');
        },
        describe(event: FocusEvent) {
            if (!(event.target instanceof Element)) return;
            this.clearDescription();
            described = event.target;
            const ids = described.getAttribute('aria-describedby')?.split(/\s+/).filter(Boolean) ?? [];
            described.setAttribute('aria-describedby', [...ids, this.tooltipId].join(' '));
            this.tooltipVisible = true;
        },
        clearDescription() {
            if (!described) return;
            // Keep descriptions supplied by the host, including validation errors.
            const ids = described.getAttribute('aria-describedby')?.split(/\s+/)
                .filter(id => id && id !== this.tooltipId);
            if (ids?.length) described.setAttribute('aria-describedby', ids.join(' '));
            else described.removeAttribute('aria-describedby');
            described = null;
        },
        leave() {
            if (!this.$refs.content?.contains(document.activeElement)) this.hide();
        },
        hide() {
            this.clearDescription();
            this.tooltipVisible = false;
        },
        escape(event: KeyboardEvent) {
            if (!this.tooltipVisible) return;
            this.hide();
            event.stopPropagation();
        },
        destroy() {
            this.clearDescription();
        },
    });
}
