import { component, type Id, type Stop } from './alpine';
import { addLayer } from './layers';

export interface Found {
    id: number;
    conversation: number | string;
    chat?: string;
    sender: string;
    time: string;
    month: string;
    text: string;
    links: { label: string; url: string }[];
    kind: string;
    attachment?: number;
    name?: string;
    url?: string;
    thumb?: string | null;
    size?: string | null;
    extension?: string;
}

interface Answer {
    items: Found[];
    more: boolean;
    total: number | null;
    next: number | null;
}

interface Sender {
    id: number;
    name: string;
    avatar: string | null;
}

interface Day {
    day: number;
    date: string;
    active: boolean;
}

const JUMP = 'wirechat-jump';

const zone = () => Intl.DateTimeFormat().resolvedOptions().timeZone;
const pad = (value: number) => String(value).padStart(2, '0');
const monthOf = (at: Date) => at.getFullYear() + '-' + pad(at.getMonth() + 1);

async function ask<T>(url: string, params: Record<string, Id | null | undefined>, signal: AbortSignal): Promise<T> {
    const query = new URLSearchParams({ timezone: zone() });
    for (const [key, value] of Object.entries(params)) {
        if (value !== null && value !== undefined && value !== '') query.set(key, String(value));
    }
    const response = await fetch(`${url}?${query}`, { signal, credentials: 'same-origin', headers: { Accept: 'application/json' } });
    if (!response.ok) throw new Error(String(response.status));

    return await response.json() as T;
}

/**
 * Shows a message: the open chat takes it when it is that chat; otherwise the
 * id waits in the session until the chat it belongs to has been opened.
 */
export function showMessage(conversation: Id, id: number, open?: () => void) {
    const event = new CustomEvent('wc-jump', { detail: { conversation, id }, cancelable: true });
    window.dispatchEvent(event);
    if (event.defaultPrevented || !open) return;
    sessionStorage.setItem(JUMP, JSON.stringify({ conversation, id }));
    open();
}

/** The message a chat that has just opened was asked to show. */
export function takeJump(conversation: Id): number | undefined {
    try {
        const stored = JSON.parse(sessionStorage.getItem(JUMP) ?? 'null') as { conversation: Id; id: number } | null;
        if (!stored || String(stored.conversation) !== String(conversation)) return;
        sessionStorage.removeItem(JUMP);

        return stored.id;
    } catch {
        return;
    }
}

// The newest request wins; an older answer is dropped.
function latest() {
    let active: AbortController | undefined;

    return {
        next() {
            active?.abort();
            active = new AbortController();

            return active.signal;
        },
        stop() {
            active?.abort();
        },
    };
}

/** Search of the open chat: results, sender, type and the calendar. */
export function wirechatSearch() {
    const results = latest();
    const extra = latest();
    let timer: number | undefined;

    return component()({
        open: false,
        q: '',
        type: '',
        sender: null as Sender | null,
        senders: [] as Sender[],
        picking: false,
        member: '',
        items: [] as Found[],
        total: 0,
        more: false,
        next: null as number | null,
        date: '',
        index: 0,
        searched: false,
        loading: false,
        listed: false,
        calendar: false,
        month: monthOf(new Date()),
        days: [] as string[],

        destroy() {
            clearTimeout(timer);
            results.stop();
            extra.stop();
        },
        // A page can hold several chats: only the events of this one count.
        mine(event: Event): boolean {
            const from = event.target instanceof Element ? event.target.closest('[wire\\:id]') : null;

            return from === this.$root.closest('[wire\\:id]');
        },
        requested(event: Event) {
            if (this.mine(event)) this.show();
        },
        dated(event: CustomEvent<{ date: string }>) {
            if (this.mine(event)) this.openCalendar(event.detail.date);
        },
        show() {
            this.open = true;
            this.$nextTick(() => (this.$refs.input as HTMLInputElement | undefined)?.focus());
        },
        close() {
            results.stop();
            clearTimeout(timer);
            Object.assign(this, { open: false, calendar: false, picking: false, listed: false, q: '', type: '', date: '', sender: null, items: [], total: 0, searched: false, loading: false });
        },
        typed() {
            clearTimeout(timer);
            timer = window.setTimeout(() => void this.run(), 300);
        },
        setType(type: string) {
            this.type = this.type === type ? '' : type;
            this.listed = this.type !== '' || this.listed;
            void this.run();
        },
        async run() {
            clearTimeout(timer);
            const signal = results.next();
            if (!this.q.trim() && !this.sender && !this.type && !this.date) {
                Object.assign(this, { items: [], total: 0, more: false, searched: false, loading: false });
                return;
            }
            this.loading = true;
            try {
                const answer = await ask<Answer>(this.$root.dataset.url!, { q: this.q.trim(), type: this.type, sender: this.sender?.id, date: this.date }, signal);
                Object.assign(this, { items: answer.items, more: answer.more, next: answer.next, total: answer.total ?? 0, index: 0, searched: true, loading: false });
                if (!this.listed && answer.items[0]) this.jump(0);
            } catch (error) {
                if (!signal.aborted) Object.assign(this, { items: [], total: 0, searched: true, loading: false });
            }
        },
        async loadMore() {
            if (!this.more || this.loading || this.next === null) return;
            const signal = results.next();
            this.loading = true;
            try {
                const answer = await ask<Answer>(this.$root.dataset.url!, { q: this.q.trim(), type: this.type, sender: this.sender?.id, date: this.date, before: this.next }, signal);
                this.items = this.items.concat(answer.items);
                this.more = answer.more;
                this.next = answer.next;
            } finally {
                if (!signal.aborted) this.loading = false;
            }
        },
        jump(index: number) {
            const item = this.items[index];
            if (!item) return;
            this.index = index;
            showMessage(item.conversation, item.id);
        },
        choose(index: number) {
            this.listed = false;
            this.jump(index);
        },
        async step(delta: number) {
            const next = this.index + delta;
            if (next < 0) return;
            if (next >= this.items.length) await this.loadMore();
            if (next < this.items.length) this.jump(next);
        },
        get counter(): string {
            if (!this.searched) return '';
            if (!this.total) return this.$root.dataset.none!;

            return this.$root.dataset.counter!.replace(':current', String(this.index + 1)).replace(':total', String(this.total));
        },

        pickSender() {
            this.picking = !this.picking;
            this.calendar = false;
            if (!this.picking) return;
            this.member = '';
            void this.findSenders();
            this.$nextTick(() => (this.$refs.member as HTMLInputElement | undefined)?.focus());
        },
        async findSenders() {
            const signal = extra.next();
            try {
                this.senders = (await ask<{ senders: Sender[] }>(this.$root.dataset.url!, { mode: 'senders', q: this.member }, signal)).senders;
            } catch {
                if (!signal.aborted) this.senders = [];
            }
        },
        from(sender: Sender | null) {
            this.sender = sender;
            this.picking = false;
            void this.run();
        },

        openCalendar(at?: string) {
            const date = at ? new Date(at) : new Date();
            this.month = monthOf(Number.isNaN(date.getTime()) ? new Date() : date);
            this.open = true;
            this.calendar = true;
            this.picking = false;
            void this.loadDays();
        },
        toggleCalendar() {
            if (this.calendar) this.calendar = false;
            else this.openCalendar();
        },
        async loadDays() {
            const signal = extra.next();
            this.days = [];
            try {
                this.days = (await ask<{ days: string[] }>(this.$root.dataset.url!, { mode: 'days', month: this.month }, signal)).days;
            } catch {
                // The days stay disabled.
            }
        },
        turn(delta: number) {
            const [year, month] = this.month.split('-').map(Number);
            this.month = monthOf(new Date(year!, month! - 1 + delta, 1));
            void this.loadDays();
        },
        get monthLabel(): string {
            const [year, month] = this.month.split('-').map(Number);

            return new Date(year!, month! - 1, 1).toLocaleDateString(document.documentElement.lang || undefined, { month: 'long', year: 'numeric' });
        },
        get weekdays(): string[] {
            // 2024-01-01 was a Monday.
            return Array.from({ length: 7 }, (_, day) => new Date(2024, 0, 1 + day).toLocaleDateString(document.documentElement.lang || undefined, { weekday: 'narrow' }));
        },
        get grid(): (Day | null)[] {
            const [year, month] = this.month.split('-').map(Number);
            const blanks = (new Date(year!, month! - 1, 1).getDay() + 6) % 7;
            const count = new Date(year!, month!, 0).getDate();

            return [
                ...Array<null>(blanks).fill(null),
                ...Array.from({ length: count }, (_, index) => {
                    const date = this.month + '-' + pad(index + 1);

                    return { day: index + 1, date, active: this.days.includes(date) };
                }),
            ];
        },
        clearDate() {
            this.date = '';
            void this.run();
        },
        // With something searched for, the day narrows it; alone it is a place to go.
        async goTo(date: string) {
            if (this.q.trim() || this.sender || this.type) {
                this.date = date;
                this.calendar = false;
                void this.run();
                return;
            }
            const signal = extra.next();
            const answer = await ask<{ id: number | null }>(this.$root.dataset.url!, { mode: 'day', date }, signal);
            this.calendar = false;
            if (answer.id !== null) showMessage(this.$root.dataset.conversation!, answer.id);
        },
    });
}

/** Search of all chats, in a dialog of the chat list. */
export function wirechatGlobalSearch() {
    const results = latest();
    let timer: number | undefined;
    let release: Stop | undefined;

    return component()({
        q: '',
        type: '',
        date: '',
        items: [] as Found[],
        more: false,
        next: null as number | null,
        searched: false,
        loading: false,

        destroy() {
            clearTimeout(timer);
            results.stop();
            release?.();
        },
        // Only the button of this list: a page can hold a full list and a widget.
        requested(event: CustomEvent<{ q: string }>) {
            const from = event.target instanceof Element ? event.target.closest('[wire\\:id]') : null;
            if (from === this.$root.closest('[wire\\:id]')) this.show(event.detail.q);
        },
        show(query: string) {
            const dialog = this.$refs.dialog as HTMLDialogElement;
            if (dialog.open) return;
            dialog.showModal();
            release = addLayer(this.$root, () => this.close());
            if (query) this.q = query;
            void this.run();
        },
        close() {
            (this.$refs.dialog as HTMLDialogElement).close();
        },
        closed() {
            results.stop();
            release?.();
            release = undefined;
        },
        closeOnBackdrop(event: MouseEvent) {
            if (event.target instanceof HTMLDialogElement) this.close();
        },
        typed() {
            clearTimeout(timer);
            timer = window.setTimeout(() => void this.run(), 300);
        },
        setType(type: string) {
            this.type = this.type === type ? '' : type;
            void this.run();
        },
        async run(before?: number) {
            clearTimeout(timer);
            const signal = results.next();
            if (!this.q.trim() && !this.type && !this.date) {
                Object.assign(this, { items: [], more: false, searched: false, loading: false });
                return;
            }
            this.loading = true;
            try {
                const answer = await ask<Answer>(this.$root.dataset.url!, { q: this.q.trim(), type: this.type, date: this.date, before }, signal);
                this.items = before ? this.items.concat(answer.items) : answer.items;
                Object.assign(this, { more: answer.more, next: answer.next, searched: true, loading: false });
            } catch {
                if (!signal.aborted) Object.assign(this, { items: [], more: false, searched: true, loading: false });
            }
        },
        loadMore() {
            if (this.next !== null && !this.loading) void this.run(this.next);
        },
        choose(index: number) {
            const item = this.items[index];
            if (!item) return;
            const { widget, chatUrl } = this.$root.dataset;
            this.close();
            showMessage(item.conversation, item.id, () => {
                if (widget === '1') window.Livewire.dispatch('open-chat', { conversation: item.conversation });
                else window.Livewire.navigate(chatUrl!.replace('__chat__', encodeURIComponent(String(item.conversation))));
            });
        },
    });
}

/** What was shared in a chat, in its info panel: a grid of photos and videos, lists for the rest. */
export function wirechatSharedMedia() {
    const results = latest();
    let observer: IntersectionObserver | undefined;
    let timer: number | undefined;

    return component()({
        tab: 'media',
        q: '',
        items: [] as Found[],
        more: false,
        loading: false,

        init() {
            void this.load();
            observer = new IntersectionObserver((entries) => {
                if (entries.some((entry) => entry.isIntersecting)) this.loadMore();
            });
            this.$nextTick(() => {
                if (this.$refs.more) observer?.observe(this.$refs.more);
            });
        },
        destroy() {
            clearTimeout(timer);
            observer?.disconnect();
            results.stop();
        },
        select(tab: string) {
            this.tab = tab;
            this.q = '';
            this.items = [];
            void this.load();
        },
        typed() {
            clearTimeout(timer);
            timer = window.setTimeout(() => void this.load(), 300);
        },
        async load(before?: number) {
            const signal = results.next();
            this.loading = true;
            try {
                const answer = await ask<Answer>(this.$root.dataset.url!, { type: this.tab, q: this.q.trim(), before }, signal);
                this.items = before ? this.items.concat(answer.items) : answer.items;
                this.more = answer.more;
                this.loading = false;
            } catch {
                if (!signal.aborted) Object.assign(this, { more: false, loading: false });
            }
        },
        loadMore() {
            const last = this.items[this.items.length - 1];
            if (this.more && !this.loading && last) void this.load(last.id);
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
        view(item: Found) {
            window.dispatchEvent(new CustomEvent('wc-view-media', { detail: { conversation: item.conversation, id: item.attachment } }));
        },
        showInChat(item: Found) {
            const { conversation, id } = item;
            window.Livewire.dispatch('closeChatDrawer');
            showMessage(conversation, id);
        },
    });
}
