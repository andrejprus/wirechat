/** How far a scrolling box is from its end, in pixels. */
export const fromEnd = (box: Element) => box.scrollHeight - box.clientHeight - box.scrollTop;

/** CSS handles ordinary panels. Explicit jumps also work inside the virtual lists. */
export const scrollBehavior = (): ScrollBehavior =>
    typeof matchMedia === 'function' && !matchMedia('(prefers-reduced-motion: reduce)').matches ? 'smooth' : 'instant';

// A mouse notch in Chromium can arrive as one large pixel jump. Leave
// trackpad streams, horizontal gestures, zoom and controls to the browser.
function notch(event: WheelEvent): boolean {
    const step = Math.abs(event.deltaY);
    if (!step || event.deltaX || !Number.isInteger(step)) return false;
    if (event.deltaMode === WheelEvent.DOM_DELTA_LINE) return step <= 6;
    return event.deltaMode === WheelEvent.DOM_DELTA_PIXEL && step <= 600 &&
        (step % 100 === 0 || step % 120 === 0);
}

function wheelBox(event: WheelEvent): HTMLElement | undefined {
    if (!(event.target instanceof Element)) return;
    const root = document.scrollingElement;
    const page = document.documentElement.matches('[data-wirechat-appearance], :has(meta[name="wirechat-app"])');
    const scope = page ? root : event.target.closest(
        '[data-wc-widget], [data-wc-widget-owner], [data-wc-dialog], [data-wc-presence-scope], [data-wc-chat-root], [data-wc-pane], [data-wc-message-menu]',
    );
    if (!scope) return;
    for (const box of event.composedPath()) {
        if (!(box instanceof HTMLElement)) continue;
        if (box.matches('input, textarea, select, [contenteditable], iframe, video, audio, canvas')) return;
        const limit = box.scrollHeight - box.clientHeight;
        if (limit > 0) {
            const style = getComputedStyle(box);
            if (['auto', 'scroll'].includes(style.overflowY) || (box === root && style.overflowY === 'visible')) {
                if (style.scrollSnapType !== 'none') return;
                if (event.deltaY < 0 ? box.scrollTop > 0 : box.scrollTop < limit - 1) return box;
                if (style.overscrollBehaviorY !== 'auto') return;
            }
        }
        if (box === scope) return;
    }
    return undefined;
}

/** One listener for the document, including replaced Livewire pages and drawers. */
export function smoothMouseWheel() {
    if (typeof document === 'undefined' || !document.documentElement?.addEventListener ||
        typeof window.matchMedia !== 'function') return;

    const enabled = window.matchMedia('(any-pointer: fine) and (prefers-reduced-motion: no-preference)');
    const targets = new WeakMap<HTMLElement, { top: number; delta: number; at: number }>();
    let precisionUntil = 0;
    const wheel = (event: WheelEvent) => {
        if (!event.isTrusted || !event.cancelable || event.defaultPrevented ||
            event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
        if (!notch(event)) {
            precisionUntil = event.timeStamp + 160;
            return;
        }
        if (event.timeStamp < precisionUntil) return;
        const box = wheelBox(event);
        if (!box) return;

        const line = event.deltaMode === WheelEvent.DOM_DELTA_LINE
            ? parseFloat(getComputedStyle(box).lineHeight) || 16 : 1;
        const delta = event.deltaY * line;
        const pending = targets.get(box);
        const from = pending && event.timeStamp - pending.at < 190 && pending.delta * delta > 0
            ? pending.top : box.scrollTop;
        const top = Math.max(0, Math.min(box.scrollHeight - box.clientHeight, from + delta));
        event.preventDefault();
        targets.set(box, { top, delta, at: event.timeStamp });
        box.scrollTo({ top, behavior: 'smooth' });
    };
    const sync = () => {
        if (enabled.matches) document.documentElement.addEventListener('wheel', wheel, { passive: false });
        else document.documentElement.removeEventListener('wheel', wheel);
    };
    enabled.addEventListener('change', sync);
    sync();
}
