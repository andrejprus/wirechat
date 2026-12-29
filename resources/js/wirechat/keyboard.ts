/*
 * An iPhone keyboard covers the page without making it any lower, so the room kept above the home
 * indicator would stand empty between a field and the keyboard. The root element says when the
 * keyboard is open, and the styles drop that room.
 */

/** More than a browser's own bars take from the page, less than any keyboard on the screen. */
const KEYBOARD = 150;

declare global {
    interface Window {
        WirechatKeyboard?: true;
    }
}

export function watchKeyboard(): void {
    if (typeof document === 'undefined' || typeof document.addEventListener !== 'function') return;
    const view = window.visualViewport;
    if (!view || window.WirechatKeyboard) return;
    window.WirechatKeyboard = true;

    const measure = () => {
        const root = document.documentElement;
        // Times the scale: zooming in shows less, but covers nothing.
        root.toggleAttribute('data-wc-keyboard', root.clientHeight - view.height * view.scale > KEYBOARD);
    };

    view.addEventListener('resize', measure);
    window.addEventListener('resize', measure);
    // wire:navigate gives the root element the attributes of the next page only.
    document.addEventListener('livewire:navigated', measure);
    measure();
}
