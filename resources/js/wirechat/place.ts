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

/** Before opening on a short screen: brings the trigger to the top, so that what opens has room. */
export function makeRoom(anchor: Element, wanted: number) {
    anchor.scrollIntoView({ block: 'nearest' });
    const { above, below } = roomBeside(anchor);
    if (Math.max(above, below) < Math.min(wanted, ENOUGH)) anchor.scrollIntoView({ block: 'start' });
}

/** Hangs a popover of the top layer on the side of its trigger with room, no higher than that room. */
export function placePanel(panel: HTMLElement, anchor: Element, width: number, wanted: number, gap = 4): 'top' | 'bottom' {
    const { at, above, below } = roomBeside(anchor, gap);
    const side = below < wanted && above > below ? 'top' : 'bottom';
    const start = document.dir === 'rtl' ? at.right - width : at.left;

    Object.assign(panel.style, {
        width: width + 'px',
        maxHeight: Math.max(0, Math.min(side === 'top' ? above : below, wanted)) + 'px',
        left: Math.max(EDGE, Math.min(start, window.innerWidth - width - EDGE)) + 'px',
        top: side === 'top' ? 'auto' : at.bottom + gap + 'px',
        bottom: side === 'top' ? window.innerHeight - at.top + gap + 'px' : 'auto',
    });

    return side;
}

/** Calls back while the visible viewport or anything scrolled around changes. Returns how to stop. */
export function followViewport(changed: (event: Event) => void): Stop {
    const view = window.visualViewport;
    window.addEventListener('resize', changed);
    document.addEventListener('scroll', changed, true);
    view?.addEventListener('resize', changed);
    view?.addEventListener('scroll', changed);

    return () => {
        window.removeEventListener('resize', changed);
        document.removeEventListener('scroll', changed, true);
        view?.removeEventListener('resize', changed);
        view?.removeEventListener('scroll', changed);
    };
}
