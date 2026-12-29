import { disposer } from './disposer';

/** The longest pause after answers that failed. */
const slowest = 60_000;
/** A request that gets no answer is given up. */
const patience = 20_000;
/** A page shown again settles what can be seen of it before it asks. */
const settle = 250;

/**
 * For a panel without broadcasting, whose root then says where to ask. While the
 * page is visible and the root is on screen, asks every `every` milliseconds for
 * the digest of what the root shows, and calls `changed` only when the answer
 * differs from the last one. Returns what stops it, or nothing when the root
 * gives no address.
 */
export function watchChanges(root: HTMLElement, every: number, changed: () => Promise<unknown>) {
    const url = root.dataset?.wcChanges;
    if (!url) return;

    const stops = disposer();
    // Without the digest of what was rendered, the first answer reads once.
    let known = root.dataset.wcDigest ?? '';
    let timer: number | undefined;
    let asking: AbortController | undefined;
    let stopped = false;
    let refused = false;
    // Kept apart: an answer that arrives says nothing about a refresh that fails.
    let unanswered = 0;
    let unread = 0;

    const pause = () => {
        clearTimeout(timer);
        asking?.abort();
        asking = undefined;
    };

    const stop = () => {
        stopped = true;
        pause();
        stops.dispose();
    };

    const schedule = (delay: number) => {
        clearTimeout(timer);
        if (!stopped && document.visibilityState === 'visible') timer = window.setTimeout(ask, delay);
    };

    const next = () => Math.min(every * 2 ** Math.max(unanswered, unread), slowest);

    async function ask() {
        if (asking || !root.isConnected) return;
        // A list behind the open chat on a phone, or a closed widget: nobody sees it.
        if (!root.getClientRects().length) return schedule(every);

        const request = asking = new AbortController();
        const given = window.setTimeout(() => request.abort(), patience);
        let status = 0;
        let digest: unknown;
        try {
            const response = await fetch(url!, {
                credentials: 'same-origin',
                cache: 'no-store',
                // Named as a script's request, so that it never becomes the session's previous page.
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: request.signal,
            });
            status = response.status;
            if (response.ok) digest = (await response.json() as { digest?: unknown }).digest;
        } catch {
            // Offline, or given up: asked again later.
        } finally {
            clearTimeout(given);
        }

        // The page was hidden or left while the answer was on its way.
        if (asking !== request || !root.isConnected) return;
        asking = undefined;

        if (typeof digest === 'string') {
            unanswered = 0;
            refused = false;
            if (digest !== known) {
                const before = known;
                known = digest;
                changed().then(() => { unread = 0; }, () => {
                    // Still owed: the next answer differs again.
                    known = before;
                    unread++;
                });
            } else {
                unread = 0;
            }
        } else if (status === 401 || status === 419) {
            // Signed out. The next thing the person does says so.
            return stop();
        } else {
            unanswered++;
            // Removed, or locked behind its PIN: one refresh shows what is left.
            if (!refused && (status === 403 || status === 404 || status === 423)) {
                refused = true;
                changed().catch(() => {});
            }
        }

        schedule(next());
    }

    stops.on(document, 'visibilitychange', () => {
        if (document.visibilityState === 'visible') schedule(settle);
        else pause();
    });
    stops.on(window, 'online', () => {
        unanswered = 0;
        schedule(settle);
    });
    schedule(every);

    return stop;
}
