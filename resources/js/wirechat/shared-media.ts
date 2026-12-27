import { focusButton, openDrawer, widgetOwner } from './actions';
import { component, type Stop } from './alpine';
import { headerOf } from './chat-menu';
import { ask, latest, showMessage, type Answer, type Found } from './search';

interface Summary {
    counts: Record<string, number>;
    recent: Found[];
}

const total = (counts: Record<string, number> | null) => Object.values(counts ?? {}).reduce((sum, count) => sum + count, 0);

/** The chat drops what was removed; so does a list that already holds it. */
function onRemoved(root: HTMLElement, then: (ids: number[]) => void): Stop | undefined {
    const chat = headerOf(root.dataset.conversation ?? '', root.closest('[data-wc-widget]') ?? document)?.closest('[wire\\:id]');
    if (!chat) return;
    const listener = (event: Event) => {
        if (event.target === chat) then((event as CustomEvent<{ ids: number[] }>).detail.ids);
    };
    chat.addEventListener('wc-messages-removed', listener);

    return () => chat.removeEventListener('wc-messages-removed', listener);
}

function view(item: Found) {
    window.dispatchEvent(new CustomEvent('wc-view-media', { detail: { conversation: item.conversation, id: item.attachment } }));
}

/** The window with everything shared in a chat: a tab per kind, grouped by month. */
export function wirechatSharedMedia() {
    const results = latest();
    const totals = latest();
    let observer: IntersectionObserver | undefined;
    let timer: number | undefined;
    let stop: Stop | undefined;
    let failedBefore: number | undefined;
    let scrolled: [Element, number][] = [];

    return component()({
        tab: 'media',
        q: '',
        items: [] as Found[],
        more: false,
        loading: false,
        failed: false,
        counts: null as Record<string, number> | null,

        init() {
            observer = new IntersectionObserver((entries) => {
                if (entries.some((entry) => entry.isIntersecting)) this.loadMore();
            });
            stop = onRemoved(this.$root, (ids) => void this.drop(ids));
            // The drawer's dialogs share their scrolling boxes: the window starts at its
            // top, and the panel under it is found again where it was left.
            for (let box = this.$root.parentElement; box && this.$root.dataset.summary; box = box.parentElement) {
                if (box.scrollTop) scrolled.push([box, box.scrollTop]);
                box.scrollTop = 0;
                if (box.hasAttribute('data-modal-type')) break;
            }
            this.watchEnd();
            void this.start();
        },
        destroy() {
            clearTimeout(timer);
            observer?.disconnect();
            stop?.();
            results.stop();
            totals.stop();
            const places = scrolled;
            scrolled = [];
            // The panel under it is shown a few frames later, and cannot be scrolled until then.
            const restore = (frames: number) => requestAnimationFrame(() => {
                const short = places.filter(([box, top]) => { box.scrollTop = top; return box.scrollTop < top - 1; });
                if (short.length && frames) restore(frames - 1);
            });
            restore(60);
        },
        async drop(ids: number[]) {
            this.items = this.items.filter((item) => !ids.includes(item.id));
            if (!this.$root.dataset.summary || !await this.recount() || this.counts?.[this.tab]) return;
            // The last one of this kind went, and its tab with it.
            const next = Object.keys(this.counts ?? {}).find((kind) => this.counts?.[kind]);
            if (next) this.select(next);
        },
        // Scrolls the row of tabs only: scrollIntoView would move the drawer too.
        revealTab() {
            this.$nextTick(() => requestAnimationFrame(() => {
                const tab = this.$root.querySelector<HTMLElement>(`[role=tab][data-kind="${this.tab}"]`);
                const list = tab?.parentElement;
                if (!tab || !list) return;
                const at = tab.getBoundingClientRect();
                const box = list.getBoundingClientRect();
                if (at.left < box.left) list.scrollLeft += at.left - box.left;
                else if (at.right > box.right) list.scrollLeft += at.right - box.right;
            }));
        },
        // A published copy of the old list has no counts and starts at once.
        async start() {
            if (!this.$root.dataset.summary) return this.load();
            this.failed = false;
            if (!await this.recount()) return;
            const asked = this.$root.dataset.tab;
            const first = [...this.$root.querySelectorAll<HTMLElement>('[role=tab]')].map((tab) => tab.dataset.kind!);
            this.tab = [asked, ...first].find((kind) => kind && this.counts?.[kind]) ?? this.tab;
            if (!total(this.counts)) return;
            this.revealTab();
            void this.load();
        },
        async recount(): Promise<boolean> {
            const signal = totals.next();
            try {
                this.counts = (await ask<Summary>(this.$root.dataset.url!, { mode: 'summary' }, signal)).counts;

                return true;
            } catch {
                if (!signal.aborted && !this.counts) this.failed = true;

                return false;
            }
        },
        get ready(): boolean {
            return this.counts !== null;
        },
        get nothing(): boolean {
            return this.counts !== null && total(this.counts) === 0;
        },
        shows(kind: string): boolean {
            return !!this.counts?.[kind];
        },
        count(kind: string): string {
            return String(this.counts?.[kind] ?? '');
        },
        watchEnd() {
            this.$nextTick(() => {
                const end = this.$refs.more;
                if (!end) return;
                // Watching again reports an end that is still in view after a page.
                observer?.unobserve(end);
                observer?.observe(end);
            });
        },
        select(tab: string) {
            clearTimeout(timer);
            this.tab = tab;
            this.q = '';
            this.items = [];
            this.more = false;
            this.revealTab();
            void this.load();
        },
        // The arrows move between the tabs that are shown, the other way right to left.
        move(event: KeyboardEvent) {
            const tabs = [...this.$root.querySelectorAll<HTMLElement>('[role=tab]')].filter((tab) => tab.offsetParent !== null);
            const at = tabs.indexOf(event.target as HTMLElement);
            const forward = getComputedStyle(this.$root).direction === 'rtl' ? 'ArrowLeft' : 'ArrowRight';
            const back = forward === 'ArrowRight' ? 'ArrowLeft' : 'ArrowRight';
            const to = event.key === forward ? at + 1 : event.key === back ? at - 1
                : event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : null;
            if (at < 0 || to === null) return;
            event.preventDefault();
            const next = tabs[(to + tabs.length) % tabs.length]!;
            next.focus({ preventScroll: true });
            this.select(next.dataset.kind!);
        },
        typed() {
            clearTimeout(timer);
            // The pages of the old name must not be continued.
            this.more = false;
            timer = window.setTimeout(() => void this.load(), 300);
        },
        async load(before?: number) {
            const signal = results.next();
            this.loading = true;
            this.failed = false;
            try {
                const answer = await ask<Answer>(this.$root.dataset.url!, { type: this.tab, q: this.q.trim(), before }, signal);
                this.items = before ? this.items.concat(answer.items) : answer.items;
                this.more = answer.more;
                this.loading = false;
                this.watchEnd();
            } catch {
                if (signal.aborted) return;
                failedBefore = before;
                // A first page that failed leaves nothing of the previous list behind.
                if (!before) Object.assign(this, { items: [], more: false });
                Object.assign(this, { failed: true, loading: false });
            }
        },
        loadMore() {
            const last = this.items[this.items.length - 1];
            if (this.more && !this.loading && !this.failed && last) void this.load(last.id);
        },
        retry() {
            if (this.$root.dataset.summary && !this.counts) void this.start();
            else void this.load(failedBefore);
        },
        get months(): { month: string; items: Found[] }[] {
            const months: { month: string; items: Found[] }[] = [];
            for (const item of this.items) {
                const last = months[months.length - 1];
                if (last?.month === item.month) last.items.push(item);
                else months.push({ month: item.month, items: [item] });
            }

            return months;
        },
        view,
        // Each part is isolated: a size or a name must not be reordered in a right-to-left page.
        meta(item: Found): string {
            return [item.length, item.size, item.date || item.time, item.sender].filter(Boolean)
                .map((part) => `\u2068${part}\u2069`).join(' · ');
        },
        showInChat(item: Found) {
            const { conversation, id } = item;
            // The whole stack closes: the message is in the chat under it.
            window.Livewire.dispatch('closeChatDrawer', { force: true, widgetId: widgetOwner(this.$el) });
            showMessage(conversation, id);
        },
    });
}

/** The block of an info panel: the newest pictures and how much of each kind there is. */
export function wirechatSharedPreview() {
    const request = latest();
    let stop: Stop | undefined;

    return component()({
        counts: null as Record<string, number> | null,
        recent: [] as Found[],
        loading: false,
        failed: false,

        init() {
            stop = onRemoved(this.$root, () => void this.load());
            void this.load();
        },
        destroy() {
            stop?.();
            request.stop();
        },
        retry() {
            void this.load();
        },
        async load() {
            const signal = request.next();
            this.loading = true;
            this.failed = false;
            try {
                const summary = await ask<Summary>(this.$root.dataset.url!, { mode: 'summary' }, signal);
                Object.assign(this, { counts: summary.counts, recent: summary.recent, loading: false });
            } catch {
                if (!signal.aborted) Object.assign(this, { failed: true, loading: false });
            }
        },
        get total(): number {
            return total(this.counts);
        },
        get nothing(): boolean {
            return this.counts !== null && total(this.counts) === 0;
        },
        shows(kind: string): boolean {
            return !!this.counts?.[kind];
        },
        count(kind: string): string {
            return String(this.counts?.[kind] ?? '');
        },
        open(event: MouseEvent, tab?: string) {
            focusButton(event);
            const { conversation, panel, widget } = this.$root.dataset;
            openDrawer(this.$el, 'ChatDrawer', {
                component: 'wirechat.chat.shared',
                arguments: { conversation: conversation ?? null, panel: panel ?? null, widget: widget === '1', tab: tab ?? null },
            });
        },
        view,
    });
}
