import type { Stop } from './alpine';

/*
 * The phone's Back closes what lies over the chat, topmost first. Each open
 * layer owns one history entry with the page's own address. Closing a layer in
 * the chat takes its entry away again. Desktop windows and widgets, which live
 * in a host's page, never touch history.
 */

interface Mark {
    page: string;
    depth: number;
}

/** A close that answers false keeps the layer open. */
type Close = () => unknown;

const open: { close: Close }[] = [];
/** Entries added above the page's own one. */
let depth = 0;
let page = token();
let travelling = false;
let scheduled = false;
/** A visit that waits until the added entries are gone. */
let visit: URL | undefined;

function token() {
    return Math.random().toString(36).slice(2);
}

function markOf(state: unknown) {
    return (state as { wcLayer?: Mark } | null)?.wcLayer;
}

function write(method: 'pushState' | 'replaceState', mark: Mark) {
    window.history[method]({ ...window.history.state, wcLayer: mark }, '');
}

function travel(entries: number) {
    travelling = true;
    window.history.go(entries);
}

function sync() {
    scheduled = false;
    if (travelling) return;
    if (open.length > depth) {
        if (depth === 0) write('replaceState', { page, depth });
        while (depth < open.length) write('pushState', { page, depth: ++depth });
    } else if (open.length < depth) {
        travel(open.length - depth);
    }
}

// Deferred, so a menu that hands over to a dialog costs no traversal.
function schedule() {
    if (scheduled) return;
    scheduled = true;
    setTimeout(sync, 0);
}

function popped(event: PopStateEvent) {
    const mark = markOf(event.state);

    if (travelling) {
        event.stopImmediatePropagation();
        travelling = false;
        depth = mark?.depth ?? 0;
        const url = visit;
        visit = undefined;
        if (url) window.Livewire.navigate(url);
        else sync();
        return;
    }

    // Another page: Livewire restores it.
    if (mark?.page !== page) {
        depth = 0;
        return;
    }

    event.stopImmediatePropagation();
    // Forward, onto the entry of a layer that is closed by now.
    if (mark.depth > depth) return travel(depth - mark.depth);

    depth = mark.depth;
    for (const layer of open.splice(depth).reverse()) layer.close();
    schedule();
}

/** Leaving the page from inside a layer: its entries go first, or Back would seem stuck. */
function leaving(event: Event) {
    const { url, history } = (event as CustomEvent<{ url: URL; history: boolean }>).detail;
    if (history || (!depth && !travelling)) return;

    event.preventDefault();
    visit = url;
    open.length = 0;
    if (!travelling) travel(-depth);
}

if (typeof window !== 'undefined' && window.history && typeof window.addEventListener === 'function'
    && typeof document !== 'undefined') {
    // Capturing runs before Livewire's own handler, which would restore a snapshot.
    window.addEventListener('popstate', popped, true);
    document.addEventListener('livewire:navigate', leaving);
    document.addEventListener('livewire:navigating', () => { open.length = 0; });
    document.addEventListener('livewire:navigated', () => {
        page = token();
        depth = 0;
    });
    // A reload keeps the entry of a layer that no longer exists.
    const stale = markOf(window.history.state)?.depth;
    if (stale) travel(-stale);
}

function handles(element: Element | null | undefined) {
    return typeof window !== 'undefined' && typeof window.addEventListener === 'function' && Boolean(window.history)
        && window.matchMedia?.('(pointer: coarse), (max-width: 767px)').matches === true
        && !element?.closest?.('[data-wc-widget], [data-wc-widget-owner]');
}

/** Registers an open layer. The returned function says it closed some other way. */
export function addLayer(element: Element | null | undefined, close: Close): Stop {
    if (!handles(element)) return () => {};

    const layer = { close };
    open.push(layer);
    schedule();

    return () => {
        const index = open.indexOf(layer);
        if (index < 0) return;
        open.splice(index, 1);
        schedule();
    };
}

/** A layer that follows an open flag, which Blade may set directly. */
export function followLayer(element: Element, close: Close) {
    let release: Stop | undefined;
    const stop = () => {
        release?.();
        release = undefined;
    };

    return {
        set(shown: unknown) {
            if (shown) release ??= addLayer(element, close);
            else stop();
        },
        stop,
    };
}
