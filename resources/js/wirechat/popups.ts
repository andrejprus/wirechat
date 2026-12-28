import type { Stop } from './alpine';

/*
 * One popup at a time on a page: opening a menu, a popover or a picker closes
 * the one that was open before, whichever component it belongs to. A long press
 * sends no click, so closing on outside clicks alone does not do this.
 */

interface Popup {
    close: () => unknown;
}

let current: Popup | undefined;

/** Registers an opened popup. The returned function says it closed. */
export function openPopup(close: Popup['close']): Stop {
    const popup = { close };
    const previous = current;
    current = popup;
    previous?.close();

    return () => {
        if (current === popup) current = undefined;
    };
}
