// File links are signed and expire. A page left open longer asks for a new one when it needs it.
import { getJson } from './request';

const file = /^(.*\/wirechat\/attachments\/\d+)(?:\/([a-z]+))?$/;

/** Each expired address is renewed once, so a file that fails for another reason cannot loop. */
const tried = new Set<string>();

/** Where to ask for a new link, or null when this is not an expired link of ours. */
function renewal(address: string): URL | null {
    let url: URL;
    try {
        url = new URL(address, location.href);
    } catch {
        return null;
    }
    const expires = Number(url.searchParams.get('expires'));
    const path = url.origin === location.origin ? file.exec(url.pathname) : null;
    if (!path || !(expires > 0 && expires * 1000 < Date.now())) return null;

    const ask = new URL(`${path[1]}/link`, location.origin);
    ask.searchParams.set('panel', url.searchParams.get('panel') ?? '');
    if (path[2]) ask.searchParams.set('size', path[2]);
    return ask;
}

async function renew(element: HTMLImageElement | HTMLMediaElement | HTMLAnchorElement, address: string, ask: URL) {
    tried.add(address);
    const { url } = await getJson<{ url: string }>(ask);
    const next = url + new URL(address, location.href).hash;
    if (element instanceof HTMLAnchorElement) {
        element.href = next;
        element.click();
        return;
    }
    if (element.dataset.wcMediaSrc) element.dataset.wcMediaSrc = next;
    element.src = next;
}

export function renewExpiredLinks() {
    if (typeof document === 'undefined') return;
    // Errors of images and media do not bubble, so they are caught on the way down.
    document.addEventListener('error', event => {
        const element = event.target;
        if (!(element instanceof HTMLImageElement || element instanceof HTMLMediaElement)) return;
        const address = element.currentSrc || element.src;
        const ask = renewal(address);
        // A refusal leaves the element as it is.
        if (ask && !tried.has(address)) void renew(element, address, ask).catch(() => {});
    }, true);
    document.addEventListener('click', event => {
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!(link instanceof HTMLAnchorElement)) return;
        const address = link.href;
        const ask = renewal(address);
        if (!ask) return;
        event.preventDefault();
        void renew(link, address, ask).catch(() => {
            const message = document.querySelector<HTMLElement>('[data-unexpected]')?.dataset.unexpected;
            window.dispatchEvent(new CustomEvent('wirechat-toast', { detail: { type: 'error', message } }));
        });
    }, true);
}
