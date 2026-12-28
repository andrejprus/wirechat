import { component } from './alpine';
import { disposer } from './disposer';

/** Waits before another try at a page that failed. After the last one the reader's next scroll asks again. */
const DELAYS = [1000, 3000, 9000];

/** A refusal stays a refusal; a lost connection or a failing server may answer the next time. */
function mayRecover(error: unknown): boolean {
    const status = (error as { status?: number | null } | undefined)?.status;
    return status == null || status === 408 || status === 429 || status >= 500;
}

type Scope = Record<string, unknown> & { $wire: Record<string, () => Promise<unknown>> };

/**
 * The end of a paged list: asks for the next page while it is in view.
 * `data-wc-action` names the server method. `data-wc-page` may name a method of
 * the surrounding list that pages with its own locks; it returns false when it
 * did not ask. `data-wc-progress` changes with every page that brought something,
 * so the same page is never asked for twice.
 */
export function wirechatAutoLoad() {
    const stops = disposer();
    let observer: IntersectionObserver | undefined;
    let timer: number | undefined;
    let frame: number | undefined;
    let asked: string | null = null;
    let failures = 0;
    let stuck = false;
    let gone = false;

    return component<Scope['$wire']>()({
        loading: false,

        init() {
            if (typeof IntersectionObserver === 'undefined') return;
            const end = this.$el;
            observer = new IntersectionObserver((entries) => {
                if (entries.at(-1)?.isIntersecting) void this.load();
            });
            observer.observe(end);

            // A changed list, also one that started over, may be asked again.
            const progress = new MutationObserver((records) => {
                if (records.some((record) => record.oldValue !== end.dataset.wcProgress)) this.retry();
            });
            progress.observe(end, { attributeFilter: ['data-wc-progress'], attributeOldValue: true });
            stops.add(() => progress.disconnect());
            // Another request may have held the list's lock. Look again once it is done.
            stops.add((this.$wire as unknown as { interceptMessage(callback: (hooks: { onFinish(handler: () => void): void }) => void): () => void })
                .interceptMessage(({ onFinish }) => onFinish(() => this.look())));

            // A list that does not overflow sends no scroll events, only the gesture.
            const again = (event: Event) => {
                if (stuck && event.target instanceof Node && (event.target.contains(end) || end.parentElement?.contains(event.target))) this.retry();
            };
            for (const type of ['scroll', 'wheel', 'touchmove']) {
                stops.on(document, type, again, { capture: true, passive: true });
            }
            stops.on(window, 'online', () => this.retry());
        },

        destroy() {
            gone = true;
            stops.dispose();
            observer?.disconnect();
            clearTimeout(timer);
            if (frame !== undefined) cancelAnimationFrame(frame);
        },

        /** Watching again reports an end that is still in view, after the page has been laid out. */
        look() {
            if (gone || frame !== undefined) return;
            frame = requestAnimationFrame(() => {
                frame = undefined;
                observer?.unobserve(this.$el);
                observer?.observe(this.$el);
            });
        },

        retry() {
            clearTimeout(timer);
            timer = undefined;
            asked = null;
            failures = 0;
            stuck = false;
            this.look();
        },

        async load() {
            if (gone || this.loading || timer !== undefined || navigator.onLine === false) return;
            const { wcAction, wcPage, wcProgress = '' } = this.$el.dataset;
            if (wcProgress === asked) {
                stuck = true;
                return;
            }

            asked = wcProgress;
            stuck = false;
            this.loading = true;
            try {
                const own = wcPage ? (this as unknown as Scope)[wcPage] : undefined;
                const answer = typeof own === 'function' ? await own.call(this) : await this.$wire[wcAction!]!();
                failures = 0;
                // A list that did not ask is looked at again after its next request.
                if (answer === false) asked = null;
                else this.look();
            } catch (error) {
                if (gone) return;
                const delay = mayRecover(error) ? DELAYS[failures] : undefined;
                if (delay === undefined) {
                    stuck = true;
                } else {
                    failures++;
                    timer = setTimeout(() => {
                        timer = undefined;
                        asked = null;
                        this.look();
                    }, delay);
                }
            } finally {
                this.loading = false;
            }
        },
    });
}
