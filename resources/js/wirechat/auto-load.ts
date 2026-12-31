import { component, type MessageHooks, type Stop } from './alpine';
import { disposer } from './disposer';

/** Waits before another try at a page that failed. After the last one the reader's next scroll asks again. */
const DELAYS = [1000, 3000, 9000];

/** A refusal stays a refusal; a lost connection or a failing server may answer the next time. */
function mayRecover(error: unknown): boolean {
    const status = (error as { status?: number | null } | undefined)?.status;
    return status == null || status === 408 || status === 429 || status >= 500;
}

type Wire = Record<string, () => Promise<unknown>> & { interceptMessage(callback: (hooks: MessageHooks) => void): Stop };
type Scope = Record<string, unknown> & { $wire: Wire };

/**
 * The end of a paged list: calls `ask` while it is in view. `data-wc-progress` changes with
 * every page that brought something, so the same page is never asked for twice. `ask` returns
 * false when it did not ask. `loading` hears when a page is on its way.
 */
export function watchEnd(end: HTMLElement, ask: () => unknown, loading: (busy: boolean) => void) {
    const stops = disposer();
    let observer: IntersectionObserver | undefined;
    let timer: number | undefined;
    let frame: number | undefined;
    let asked: string | null = null;
    let failures = 0;
    let stuck = false;
    let busy = false;
    let gone = false;

    /** Watching again reports an end that is still in view, after the page has been laid out. */
    const look = () => {
        if (gone || frame !== undefined) return;
        frame = requestAnimationFrame(() => {
            frame = undefined;
            observer?.unobserve(end);
            observer?.observe(end);
        });
    };

    const retry = () => {
        clearTimeout(timer);
        timer = undefined;
        asked = null;
        failures = 0;
        stuck = false;
        look();
    };

    const load = async () => {
        if (gone || busy || timer !== undefined || navigator.onLine === false) return;
        const progress = end.dataset.wcProgress ?? '';
        if (progress === asked) {
            stuck = true;
            return;
        }

        asked = progress;
        stuck = false;
        busy = true;
        loading(true);
        try {
            const answer = await ask();
            failures = 0;
            // A list that did not ask is looked at again after its next request.
            if (answer === false) asked = null;
            else look();
        } catch (error) {
            if (gone) return;
            const delay = mayRecover(error) ? DELAYS[failures] : undefined;
            if (delay === undefined) {
                stuck = true;
            } else {
                failures++;
                timer = window.setTimeout(() => {
                    timer = undefined;
                    asked = null;
                    look();
                }, delay);
            }
        } finally {
            busy = false;
            loading(false);
        }
    };

    if (typeof IntersectionObserver !== 'undefined') {
        observer = new IntersectionObserver((entries) => {
            if (entries.at(-1)?.isIntersecting) void load();
        });
        observer.observe(end);

        // A changed list, also one that started over, may be asked again.
        const progress = new MutationObserver((records) => {
            if (records.some((record) => record.oldValue !== end.dataset.wcProgress)) retry();
        });
        progress.observe(end, { attributeFilter: ['data-wc-progress'], attributeOldValue: true });
        stops.add(() => progress.disconnect());

        // A list that does not overflow sends no scroll events, only the gesture.
        const again = (event: Event) => {
            if (stuck && event.target instanceof Node && (event.target.contains(end) || end.parentElement?.contains(event.target))) retry();
        };
        for (const type of ['scroll', 'wheel', 'touchmove']) {
            stops.on(document, type, again, { capture: true, passive: true });
        }
        stops.on(window, 'online', retry);
    }

    return {
        look,
        stop() {
            gone = true;
            stops.dispose();
            observer?.disconnect();
            clearTimeout(timer);
            if (frame !== undefined) cancelAnimationFrame(frame);
        },
    };
}

/**
 * watchEnd() for a list that a component renders. `data-wc-action` names the server method.
 * `data-wc-page` may name a method of the surrounding list that pages with its own locks.
 */
export function wirechatAutoLoad() {
    let watched: ReturnType<typeof watchEnd> | undefined;
    let release: Stop | undefined;

    return component<Wire>()({
        loading: false,

        init() {
            if (typeof IntersectionObserver === 'undefined') return;
            const end = this.$el;
            watched = watchEnd(end, () => {
                const { wcAction, wcPage } = end.dataset;
                const own = wcPage ? (this as unknown as Scope)[wcPage] : undefined;

                return typeof own === 'function' ? own.call(this) : this.$wire[wcAction!]!();
            }, (busy) => { this.loading = busy; });
            // Another request may have held the list's lock. Look again once it is done.
            release = this.$wire.interceptMessage(({ onFinish }) => onFinish(() => watched?.look()));
        },

        destroy() {
            release?.();
            watched?.stop();
        },
    });
}
