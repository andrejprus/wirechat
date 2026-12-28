/** The class of app.scss that fades an element in. */
const FADE = 'wc-fade-in';

/** The class goes once it has played: a node moved or shown again would otherwise fade from nothing. */
function fade(element: Element): void {
    element.classList.add(FADE);
    element.addEventListener?.('animationend', () => element.classList.remove(FADE), { once: true });
}

/** Fades rows added to a list after it appeared. Those it starts with stay as they are. */
export function fadeNewRows(root: unknown, selector: string): () => void {
    if (typeof Element === 'undefined' || !(root instanceof Element) || !('MutationObserver' in window)) return () => {};

    const observer = new MutationObserver(records => {
        for (const record of records) {
            for (const node of record.addedNodes) {
                if (node instanceof Element && node.matches(selector)) fade(node);
            }
        }
    });
    observer.observe(root, { childList: true, subtree: true });

    return () => observer.disconnect();
}

/** Fades a row in, such as a message that has just arrived. */
export function fadeIn(row: Element | null | undefined): void {
    if (row) fade(row);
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
            && !media.hasAttribute('x-show')) fade(media);
    }, true);
}

/**
 * A page change cross-fades as a whole, so what fades in by itself on the new page must not
 * start from nothing under the picture of the old one.
 */
export function settleNavigatedPages(): void {
    if (typeof document === 'undefined' || typeof document.addEventListener !== 'function') return;

    const settle = () => {
        if (!document.documentElement.hasAttribute('wire:transition.navigate') || !document.startViewTransition) return;
        for (const animation of document.getAnimations()) {
            if ((animation as CSSAnimation).animationName === 'wc-fade') animation.finish();
        }
    };
    // Right after the swap, before the picture of the new page is taken; Alpine may show more after.
    document.addEventListener('livewire:navigating', event => {
        (event as CustomEvent<{ onSwap?(callback: () => void): void }>).detail?.onSwap?.(settle);
    });
    document.addEventListener('livewire:navigated', () => {
        settle();
        requestAnimationFrame(settle);
    });
}

/** What would bring a copy to life, or make it answer for the original. */
const LIVE_ATTRIBUTE = /^(x-|wire:|@|:|dusk$|name$|id$)/;

/**
 * The server drops a page before what replaces it has faded in, or before its window has faded out.
 * A still copy takes its place until then.
 */
export function holdRemovedPanes(root: unknown, time: number): () => void {
    if (typeof Element === 'undefined' || !(root instanceof Element) || !('MutationObserver' in window)) return () => {};

    const scrolled = new WeakMap<Element, number>();
    const remember = (event: Event) => {
        if (event.target instanceof Element) scrolled.set(event.target, event.target.scrollTop);
    };
    const observer = new MutationObserver(records => {
        for (const record of records) {
            for (const node of record.removedNodes) {
                // A node that is still connected was only moved.
                if (!(node instanceof HTMLElement) || node.isConnected || !node.dataset.wcPane
                    || node.style.display === 'none' || !record.target.isConnected) continue;

                const copy = node.cloneNode(true) as HTMLElement;
                delete copy.dataset.wcPane;
                copy.dataset.wcGhost = '';
                copy.dataset.wcLeaving = '';
                copy.inert = true;
                copy.setAttribute('x-ignore', '');
                const originals = [node, ...node.querySelectorAll('*')];
                const copies = [copy, ...copy.querySelectorAll('*')];
                for (const element of copies) {
                    if (element.closest('svg')) continue;
                    for (const { name } of [...element.attributes]) {
                        if (name !== 'x-ignore' && LIVE_ATTRIBUTE.test(name)) element.removeAttribute(name);
                    }
                }
                // Connecting a second picker would open its database and ask for its data.
                for (const picker of copy.querySelectorAll('emoji-picker')) picker.remove();
                record.target.appendChild(copy);
                originals.forEach((element, index) => {
                    const top = scrolled.get(element);
                    if (top && copies[index]) copies[index].scrollTop = top;
                });
                setTimeout(() => copy.remove(), time);
            }
        }
    });
    observer.observe(root, { childList: true, subtree: true });
    root.addEventListener('scroll', remember, true);

    return () => {
        observer.disconnect();
        root.removeEventListener('scroll', remember, true);
    };
}
