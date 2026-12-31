import type { Stop } from './alpine';
import { openPopup } from './popups';

/*
 * The phone's Back closes what lies over the chat, topmost first. Each open
 * layer owns one history entry with the page's own address. Closing a layer in
 * the chat takes its entry away again. Widgets, which live in a host's page,
 * never touch history, and on a desktop only a window over the whole screen does.
 * Livewire leaves a page through its own events; a router says so itself, see
 * followRouter().
 */

interface Mark {
    page: string;
    depth: number;
}

type Close = () => unknown;

/** What the layers ask of a vue-router. */
interface Router {
    beforeEach(guard: () => Promise<void> | undefined): Stop;
    afterEach(hook: (to: unknown, from: { matched: unknown[] }, failure?: unknown) => void): Stop;
}

const open: { close: Close }[] = [];
/** Entries added above the page's own one. */
let depth = 0;
let page = token();
let travelling = false;
let scheduled = false;
/** Leaving the page waits until the added entries are gone. */
let next: (() => void) | undefined;
let watching = false;
/** A router moves between the entries of this page. */
let routed = false;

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
        const leave = next;
        next = undefined;
        if (leave) leave();
        else sync();
        return;
    }

    // Another page: Livewire or the router restores it.
    if (mark?.page !== page) {
        depth = 0;
        return;
    }

    // Under a router the page's own entry is a route, unless a layer lies over it.
    if (routed && !depth && !mark.depth) return;

    event.stopImmediatePropagation();
    // Forward, onto the entry of a layer that is closed by now.
    if (mark.depth > depth) return travel(depth - mark.depth);

    depth = mark.depth;
    for (const layer of open.splice(depth).reverse()) layer.close();
    schedule();
}

/*
 * Leaving the page from inside a layer: its entries go first, or Back would
 * seem stuck. Closing the layer on the way out must not travel by itself, as
 * that would abort the page that is loading.
 */
function leaveFirst(leave: () => void, event: { preventDefault(): void }) {
    if (!depth && !travelling) return;

    event.preventDefault();
    next = leave;
    open.length = 0;
    if (!travelling) travel(-depth);
}

function navigating(event: Event) {
    const { url, history } = (event as CustomEvent<{ url: URL; history: boolean }>).detail;
    if (!history) leaveFirst(() => window.Livewire.navigate(url), event);
}

function followed(event: Event) {
    const click = event as MouseEvent;
    if (click.defaultPrevented || click.button || click.metaKey || click.ctrlKey || click.shiftKey || click.altKey) return;

    const link = (click.target as Element | null)?.closest?.<HTMLAnchorElement>('a[href]');
    if (!link || link.hasAttribute('download') || !['', '_self'].includes(link.target)
        || [...link.attributes].some(attribute => attribute.name.startsWith('wire:navigate'))
        || link.getAttribute('href')?.startsWith('#') || !link.protocol.startsWith('http')) return;

    leaveFirst(() => window.location.assign(link.href), click);
}

/*
 * A router changes what is under the layers without leaving the document: they
 * close, and their entries go before it writes its own. The router waits.
 */
function unwind(): Promise<void> | undefined {
    for (const layer of open.splice(0).reverse()) layer.close();
    if (!depth && !travelling) return undefined;

    return new Promise(resolve => {
        const earlier = next;
        const leave = () => {
            // A traversal under way may stop short of the page's own entry.
            if (depth) {
                next = leave;
                travel(-depth);
                return;
            }
            earlier?.();
            resolve();
        };
        next = leave;
        if (!travelling) travel(-depth);
    });
}

/**
 * Lets a router of this document move while layers are open. Without the call
 * nothing here knows of one.
 */
export function followRouter(router: Router): Stop {
    routed = true;
    const stops = [
        router.beforeEach(unwind),
        router.afterEach((_to, from, failure) => {
            // The first route is the page's own load, and a refused one changed nothing.
            if (failure || !from.matched.length) return;

            // Nothing stays over the next route, also where Back skipped past the layers.
            for (const layer of open.splice(0).reverse()) layer.close();
            page = token();
            depth = 0;
        }),
    ];

    return () => {
        routed = false;
        stops.forEach(stop => stop());
    };
}

/** A redirect of the server without wire:navigate loads a whole page. */
function watchRedirects() {
    if (watching || !window.Livewire?.interceptRequest) return;
    watching = true;
    let soft = false;
    window.Livewire.interceptMessage(({ onSuccess }) => {
        onSuccess(({ payload }) => { soft = Boolean(payload.effects.redirectUsingNavigate); });
    });
    window.Livewire.interceptRequest(({ onRedirect }) => {
        onRedirect(redirect => {
            // A soft redirect passes the navigation listener instead.
            if (!soft) leaveFirst(() => window.location.assign(redirect.url), redirect);
        });
    });
}

if (typeof window !== 'undefined' && window.history && typeof window.addEventListener === 'function'
    && typeof document !== 'undefined') {
    // Capturing runs before Livewire's own handler, which would restore a snapshot.
    window.addEventListener('popstate', popped, true);
    window.addEventListener('click', followed);
    document.addEventListener('livewire:navigate', navigating);
    document.addEventListener('livewire:navigating', () => { open.length = 0; });
    document.addEventListener('livewire:navigated', () => {
        page = token();
        depth = 0;
    });
    // A reload keeps the entry of a layer that no longer exists.
    const stale = markOf(window.history.state)?.depth;
    if (stale) travel(-stale);
}

function handles(element: Element | null | undefined, wholeScreen: boolean) {
    return typeof window !== 'undefined' && typeof window.addEventListener === 'function' && Boolean(window.history)
        && (wholeScreen || window.matchMedia?.('(pointer: coarse), (max-width: 767px)').matches === true)
        && !element?.closest?.('[data-wc-widget], [data-wc-widget-owner]');
}

/** Registers an open layer. The returned function says it closed some other way. */
export function addLayer(element: Element | null | undefined, close: Close, wholeScreen = false): Stop {
    // What opens over a layer closes before it, also on a desktop, where only a whole window is one.
    if (!handles(element, wholeScreen || open.length > 0)) return () => {};

    watchRedirects();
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

/** A popup that follows an open flag, which Blade may set directly. It is a layer too. */
export function followLayer(element: Element, close: Close) {
    let release: Stop | undefined;
    let popup: Stop | undefined;
    const stop = () => {
        popup?.();
        release?.();
        popup = release = undefined;
    };

    return {
        set(shown: unknown) {
            if (!shown) return stop();
            popup ??= openPopup(close);
            release ??= addLayer(element, close);
        },
        stop,
    };
}
