import { focusInPlace } from './dom';
import type { Stop } from './alpine';

const selector = '[data-wc-message-menu]';

function menuOf(target: EventTarget | null) {
    // Photos and videos belong to their message too: no browser menu on them.
    if (!(target instanceof Element) || target.closest('form, input, textarea, select, [contenteditable]')) return;
    return target.closest('[data-wc-message-content], [data-wc-quote]')?.closest('[data-message-id]')?.querySelector<HTMLElement>(selector);
}

// The history owns one pending press. Rows can leave the window while the
// finger is down. Resolve the original menu again before opening anything.
export function messageGestures() {
    let cancel: Stop | undefined;
    let held: HTMLElement | null = null;

    function show(menu: HTMLElement, x: number, y: number) {
        menu.dispatchEvent(new CustomEvent('wc-open-message-menu', { detail: { x, y } }));
    }

    return {
        pressMessage(event: PointerEvent) {
            cancel?.();
            held = null;
            if (event.pointerType === 'mouse' || !event.isPrimary || event.button !== 0) return;
            const menu = menuOf(event.target);
            if (!menu) return;
            const { pointerId, clientX: x, clientY: y, target } = event;
            const controller = new AbortController();
            const options = { signal: controller.signal, capture: true, passive: true };
            // Swiping a message to the left answers it, as long as the finger does not scroll.
            const row = menu.closest<HTMLElement>('[data-message-id]');
            const reply = row?.querySelector<HTMLElement>('[data-wc-reply]');
            const bubble = target instanceof Element ? target.closest<HTMLElement>('[data-wc-message-content]') : null;
            let pulled = 0;
            const timer = setTimeout(() => {
                stop();
                if (menu.isConnected && menuOf(target) === menu) {
                    held = menu;
                    show(menu, x, y);
                }
            }, 470);
            function stop() {
                if (bubble) bubble.style.translate = '';
                clearTimeout(timer);
                controller.abort();
                cancel = undefined;
            }
            cancel = stop;
            window.addEventListener('pointermove', move => {
                if (move.pointerId !== pointerId) return;
                const dx = move.clientX - x;
                const dy = move.clientY - y;
                if (Math.hypot(dx, dy) <= 10) return;
                clearTimeout(timer);
                if (!reply || !bubble || dx >= 0 || Math.abs(dy) > Math.abs(dx)) return stop();
                pulled = -dx;
                bubble.style.translate = `${-Math.min(pulled, 64)}px`;
            }, options);
            window.addEventListener('pointerup', up => {
                const answer = up.pointerId === pointerId && pulled > 56;
                stop();
                if (answer && reply?.isConnected) reply.click();
            }, options);
            for (const name of ['pointercancel', 'pointerdown', 'scroll']) {
                window.addEventListener(name, stop, options);
            }
            // A blur from the composer is a normal part of touching a bubble.
            window.addEventListener('blur', stop, { signal: controller.signal });
            document.addEventListener('visibilitychange', stop, options);
        },
        messageMenu(event: MouseEvent) {
            const menu = menuOf(event.target);
            if (!menu) return;
            event.preventDefault();
            cancel?.();
            if (held === menu) return; // A mobile browser may also emit a native contextmenu.
            if ('pointerType' in event && event.pointerType === 'touch') held = menu;
            show(menu, event.clientX, event.clientY);
        },
        afterMessagePress(event: MouseEvent) {
            // Do not open the link, image or quoted parent under a long press.
            // A new physical pointerdown always clears this flag first.
            if (held && event.detail && (menuOf(event.target) === held || held.contains(event.target as Node))) {
                event.preventDefault();
                event.stopImmediatePropagation();
                held = null;
            }
        },
        stopPress() {
            cancel?.();
            held = null;
        },
    };
}

// A closing menu keeps its place until it has faded out. Opening it again ends that at once.
const leaving = new WeakMap<HTMLElement, Stop>();

function afterLeave(menu: HTMLElement, clear: Stop) {
    if (typeof menu.getAnimations !== 'function') return clear();
    const finish = () => {
        if (leaving.get(menu) !== finish) return;
        leaving.delete(menu);
        clear();
    };
    leaving.set(menu, finish);
    requestAnimationFrame(() => void Promise.allSettled(menu.getAnimations().map(animation => animation.finished)).then(finish));
}

// Keep the real server-rendered actions under their message. The top layer
// avoids clipping inside a contained, scrollable history (including widgets).
// A menu opens at the pointer, or beside the button that opened it.
export function positionMessageMenu(menu: HTMLElement, x: number, y: number, close: Stop, escape: (event: KeyboardEvent) => void, button?: HTMLElement): Stop {
    leaving.get(menu)?.();
    // Measured once, before the open menu changes how its row is laid out.
    const at = button?.getBoundingClientRect() ?? new DOMRect(x, y);
    const controller = new AbortController();
    const options = { signal: controller.signal, capture: true };
    const viewport = window.visualViewport;
    menu.dataset.wcContextOpen = button ? 'trigger' : '';
    if (typeof menu.showPopover === 'function') {
        menu.popover = 'manual';
        menu.showPopover();
    }
    const bounded = (p: number, start: number, size: number, space: number) =>
        Math.max(start + 8, Math.min(p, start + space - size - 8));
    function position() {
        const left = viewport?.offsetLeft ?? 0;
        const top = viewport?.offsetTop ?? 0;
        const width = viewport?.width ?? window.innerWidth;
        const height = viewport?.height ?? window.innerHeight;
        menu.style.setProperty('--wc-menu-height', Math.max(0, height - 16) + 'px');
        // Measure the containing block too for browsers without top-layer support.
        if (!menu.popover) {
            menu.style.removeProperty('--wc-menu-x');
            menu.style.removeProperty('--wc-menu-y');
        }
        const origin = menu.popover ? { left: 0, top: 0 } : menu.getBoundingClientRect();
        const dx = bounded(button ? at.left + (at.width - menu.offsetWidth) / 2 : x, left, menu.offsetWidth, width);
        const dy = bounded(at.bottom + menu.offsetHeight + 16 > top + height ? at.top - menu.offsetHeight - 8 : at.bottom + 8, top, menu.offsetHeight, height);
        menu.style.setProperty('--wc-menu-x', (dx - origin.left) + 'px');
        menu.style.setProperty('--wc-menu-y', (dy - origin.top) + 'px');
        // It grows from the pointer or the button.
        menu.style.transformOrigin = `${at.left + at.width / 2 - dx}px ${(dy < at.top ? at.top : at.bottom) - dy}px`;
    }
    position();
    // The keys of a menu opened from its button start there.
    if (!button) focusInPlace(menu);
    // A read time can arrive after the menu opened and make it taller.
    const grown = new ResizeObserver(() => position());
    grown.observe(menu);

    const outside = (event: Event) => {
        if (!(event.target instanceof Node) || menu.contains(event.target)) return;
        // The button closes its menu by its own click.
        if (event.type === 'pointerdown' && button?.contains(event.target)) return;
        close();
    };
    // A mobile browser may return focus to the document on touch release.
    window.addEventListener('keydown', event => {
        if (event.key === 'Escape') escape(event);
    }, options);
    window.addEventListener('pointerdown', outside, options);
    // Focusing the menu can dismiss the keyboard, scroll the history and resize
    // the viewport. Only a new user gesture outside should dismiss the menu.
    window.addEventListener('wheel', outside, { ...options, passive: true });
    window.addEventListener('resize', position, options);
    viewport?.addEventListener('resize', position, options);
    return () => {
        controller.abort();
        grown.disconnect();
        afterLeave(menu, () => {
            if (menu.popover) {
                if (menu.isConnected && menu.matches(':popover-open')) menu.hidePopover();
                menu.removeAttribute('popover');
            }
            delete menu.dataset.wcContextOpen;
            menu.style.removeProperty('transform-origin');
            for (const key of ['x', 'y', 'height']) menu.style.removeProperty('--wc-menu-' + key);
        });
    };
}
