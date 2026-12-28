/** Move the keyboard focus without moving chat history or the host page. */
export function focusInPlace(element: HTMLElement | null | undefined) {
    element?.focus({ preventScroll: true });
}

/** The widget containing a control, or null on the full page. */
export function containingWidget(element: Element | null | undefined) {
    return element?.closest('[data-wc-widget]') ?? null;
}
