export const uploadNames = (root: HTMLElement) =>
    [...root.querySelectorAll<HTMLElement>('[data-wc-upload]')].map(item => item.dataset.wcUpload!);

/** A pointer must travel this far to drag, or a finger rest this long. */
const distance = 8;
const hold = 250;

/**
 * Follows one press on a pending upload. The list is not rearranged while dragging,
 * as Livewire owns it: the dragged item only follows the pointer, and the new place
 * is reported once, when it is dropped.
 */
export function dragUpload(root: HTMLElement, start: PointerEvent, drop: (from: number, to: number) => void) {
    const target = start.target as Element;
    const item = target.closest<HTMLElement>('[data-wc-upload]');
    if (!item || start.button !== 0 || !start.isPrimary || target.closest('[data-wc-no-drag]')) return;

    const touch = start.pointerType === 'touch';
    let dragging = false;
    let over: HTMLElement | null = null;
    const controller = new AbortController();
    const { signal } = controller;

    const begin = () => {
        dragging = true;
        item.classList.add('z-20', 'opacity-80', 'scale-105');
    };
    const timer = touch ? setTimeout(begin, hold) : undefined;
    const end = (event?: PointerEvent) => {
        clearTimeout(timer);
        controller.abort();
        if (!dragging) return;
        item.classList.remove('z-20', 'opacity-80', 'scale-105');
        item.style.translate = '';
        over?.classList.remove('ring-2', 'ring-primary-500', 'rounded-lg');
        if (event?.type !== 'pointerup') return;
        const names = uploadNames(root);
        // A release without a move to another item still counts as the end of a drag.
        const from = names.indexOf(item.dataset.wcUpload!);
        drop(from, over ? names.indexOf(over.dataset.wcUpload!) : from);
    };

    document.addEventListener('pointermove', event => {
        if (event.pointerId !== start.pointerId) return;
        const x = event.clientX - start.clientX;
        const y = event.clientY - start.clientY;
        if (!dragging) {
            if (Math.hypot(x, y) <= distance) return;
            // A finger that moves before the hold is scrolling the row.
            if (touch) return end();
            begin();
        }
        item.style.translate = `${x}px 0`;
        const next = [...root.querySelectorAll<HTMLElement>('[data-wc-upload]')].find(other => {
            const box = other.getBoundingClientRect();
            return other !== item && event.clientX >= box.left && event.clientX <= box.right;
        }) ?? null;
        if (next === over) return;
        over?.classList.remove('ring-2', 'ring-primary-500', 'rounded-lg');
        over = next;
        over?.classList.add('ring-2', 'ring-primary-500', 'rounded-lg');
    }, { signal });
    document.addEventListener('pointerup', event => { if (event.pointerId === start.pointerId) end(event); }, { signal });
    document.addEventListener('pointercancel', event => { if (event.pointerId === start.pointerId) end(event); }, { signal });
    // Once an item is held, the finger moves it and not the row.
    document.addEventListener('touchmove', event => { if (dragging) event.preventDefault(); }, { passive: false, signal });
    document.addEventListener('contextmenu', event => { if (touch) event.preventDefault(); }, { signal });
    document.addEventListener('livewire:navigating', () => end(), { signal });
}
