// Keeps a list or a picker inside what is visible, a phone's keyboard taken into account.
import type { Stop } from './alpine';

const EDGE = 8;
/** Less room than this on both sides is worth scrolling the trigger up for. */
const ENOUGH = 240;

/** The room above and below an element, up to the edges of the visible viewport. */
export function roomBeside(anchor: Element, gap = 4) {
    const view = window.visualViewport;
    const top = view?.offsetTop ?? 0;
    const at = anchor.getBoundingClientRect();

    return {
        at,
        above: at.top - top - EDGE - gap,
        below: top + (view?.height ?? window.innerHeight) - at.bottom - EDGE - gap,
    };
}

/** Brings the trigger into view, and to the top of a short screen, so that what opens has room. */
export function makeRoom(anchor: Element, wanted: number) {
    const { at, above, below } = roomBeside(anchor);
    const view = window.visualViewport;
    const top = view?.offsetTop ?? 0;
    const hidden = at.top < top || at.bottom > top + (view?.height ?? window.innerHeight);
    if (hidden || Math.max(above, below) < Math.min(wanted, ENOUGH)) anchor.scrollIntoView({ block: 'start' });
}

/** Hangs a popover of the top layer on the side of its trigger with room, no higher than that room. */
export function placePanel(panel: HTMLElement, anchor: Element, width: number, wanted: number, gap = 4): 'top' | 'bottom' {
    const { at, above, below } = roomBeside(anchor, gap);
    const side = below < wanted && above > below ? 'top' : 'bottom';
    const start = document.dir === 'rtl' ? at.right - width : at.left;

    // Never under the keyboard, should the trigger itself be there.
    const view = window.visualViewport;
    const height = view?.height ?? window.innerHeight;
    const hiddenBelow = window.innerHeight - (view?.offsetTop ?? 0) - height;

    Object.assign(panel.style, {
        width: width + 'px',
        maxHeight: Math.max(0, Math.min(side === 'top' ? above : below, wanted, height - EDGE * 2)) + 'px',
        left: Math.max(EDGE, Math.min(start, window.innerWidth - width - EDGE)) + 'px',
        top: side === 'top' ? 'auto' : at.bottom + gap + 'px',
        bottom: side === 'top' ? Math.max(window.innerHeight - at.top + gap, hiddenBelow + EDGE) + 'px' : 'auto',
    });

    return side;
}

/**
 * Places again while the visible viewport or anything around changes. A new size, such as a turned
 * phone or its keyboard, also brings the trigger back into view. Returns how to stop.
 */
export function followViewport(place: (event: Event) => void, anchor?: Element, wanted = 0): Stop {
    const view = window.visualViewport;
    const resized = (event: Event) => {
        if (anchor) makeRoom(anchor, wanted);
        place(event);
    };
    window.addEventListener('resize', resized);
    view?.addEventListener('resize', resized);
    view?.addEventListener('scroll', place);
    document.addEventListener('scroll', place, true);

    return () => {
        window.removeEventListener('resize', resized);
        view?.removeEventListener('resize', resized);
        view?.removeEventListener('scroll', place);
        document.removeEventListener('scroll', place, true);
    };
}
