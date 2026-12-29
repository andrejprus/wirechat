import type { Id } from './alpine';

/** Move the keyboard focus without moving chat history or the host page. */
export function focusInPlace(element: HTMLElement | null | undefined) {
    element?.focus({ preventScroll: true });
}

/** What can take the keyboard focus: a window opens on the first of these, unless one says autofocus. */
export const FOCUSABLE = 'a[href], button:not([disabled]), input:not([type=hidden]):not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])';

/** The widget containing a control, or null on the full page. */
export function containingWidget(element: Element | null | undefined) {
    return element?.closest('[data-wc-widget]') ?? null;
}

/** What holds a menu's button. Views published by earlier releases carry only the reference. */
export const MENU_ANCHOR = '[data-wc-menu-anchor], [x-ref="button"]';

/** Look up only the Livewire owner of this element, never a sibling widget. */
export function wireComponent(element: Element | null | undefined) {
    const id = element?.getAttribute('wire:id');
    return id ? window.Livewire.find(id) : undefined;
}

/** Published lists use an id, while embedded lists can repeat in the page. */
export function conversationRow(container: Element, id: Id) {
    const key = CSS.escape('conversation-' + id);
    return container.querySelector('#' + key + ', [data-wc-row=' + key + ']');
}
