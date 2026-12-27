/** The class of app.scss that fades an element in. */
const FADE = 'wc-fade-in';

/** Fades rows added to a list after it appeared. Those it starts with stay as they are. */
export function fadeNewRows(root: unknown, selector: string): () => void {
    if (typeof Element === 'undefined' || !(root instanceof Element) || !('MutationObserver' in window)) return () => {};

    const observer = new MutationObserver(records => {
        for (const record of records) {
            for (const node of record.addedNodes) {
                if (node instanceof Element && node.matches(selector)) node.classList.add(FADE);
            }
        }
    });
    observer.observe(root, { childList: true, subtree: true });

    return () => observer.disconnect();
}

/** Fades a row in, such as a message that has just arrived. */
export function fadeIn(row: Element | null | undefined): void {
    row?.classList.add(FADE);
}

/**
 * Photos of the history and of dialogs and drawers fade in once they have loaded.
 * A load event does not bubble, hence the capture. One listener serves the document.
 */
export function fadeLoadedMedia(): void {
    if (typeof document === 'undefined' || typeof document.addEventListener !== 'function') return;

    document.addEventListener('load', event => {
        const media = event.target;
        if (typeof HTMLImageElement !== 'undefined' && media instanceof HTMLImageElement && media.closest('[data-wc-chat-body], [data-wc-dialog]')
            && !media.hasAttribute('x-show')) media.classList.add(FADE);
    }, true);
}
