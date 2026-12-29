import { dateFormat } from './date-format';
import { onMessagesRemoved } from './actions';
import { component, type Id, type Stop } from './alpine';
import { iso } from './calendar';
import { closeOnBackdrop } from './dialog-layer';
import { addLayer } from './layers';
import { ask, latest, type Params } from './request';

/** A piece of a text; "hit" is what was searched for. */
export interface Part {
    t: string;
    hit: boolean;
}

export interface Found {
    id: number;
    conversation: number | string;
    chat?: string;
    chatAvatar?: string | null;
    group?: boolean;
    sender: string;
    avatar?: string | null;
    time: string;
    clock?: string;
    day?: string;
    month: string;
    text: string;
    parts?: Part[];
    links: { label: string; url: string }[];
    kind: string;
    attachment?: number;
    name?: string;
    nameParts?: Part[];
    url?: string;
    thumb?: string | null;
    size?: string | null;
    extension?: string;
    category?: string;
    date?: string;
    length?: string | null;
    duration?: number | null;
}

export interface Answer {
    items: Found[];
    more: boolean;
    total: number | null;
    next: number | string | null;
}

interface Sender {
    id: number;
    name: string;
    avatar: string | null;
}

interface Days {
    days: string[] | null;
    first?: string | null;
}

const JUMP = 'wirechat-jump';

const monthOf = (at: Date) => iso(at).slice(0, 7);

/** The first and last day of a quick choice, in the calendar of the reader. */
export function presetRange(name: string, now = new Date()): [string, string] {
    const before = (days: number) => iso(new Date(now.getFullYear(), now.getMonth(), now.getDate() - days));
    if (name === 'yesterday') return [before(1), before(1)];
    if (name === 'week') return [before(6), before(0)];
    if (name === 'days30') return [before(29), before(0)];
    if (name === 'month') return [iso(new Date(now.getFullYear(), now.getMonth(), 1)), before(0)];

    return [before(0), before(0)];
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

function storedJump(conversation: Id | null): number | undefined {
    try {
        const stored = JSON.parse(sessionStorage.getItem(JUMP) ?? 'null') as { conversation: Id; id: number } | null;

        return stored && String(stored.conversation) === String(conversation) ? stored.id : undefined;
    } catch {
        return;
    }
}

/** Whether a message waits for this chat. It stays there for takeJump(). */
export const hasJump = (conversation: Id | null) => storedJump(conversation) !== undefined;

/** The message a chat that has just opened was asked to show. */
export function takeJump(conversation: Id): number | undefined {
    const id = storedJump(conversation);
    if (id !== undefined) sessionStorage.removeItem(JUMP);

    return id;
}

// What the search shows ends inside its chat, which in a widget is shorter than the window.
function fitToChat(root: HTMLElement): Stop | undefined {
    const chat = root.closest?.<HTMLElement>('[data-wc-chat-root]');
    if (!chat || !('ResizeObserver' in window)) return;
    const bar = root.querySelector<HTMLElement>('[data-wc-search-bar]');
    const calendar = root.querySelector<HTMLElement>('[data-wc-search-calendar]');
    const observer = new ResizeObserver(() => {
        const end = chat.getBoundingClientRect().bottom;
        const room = (name: string, from: number) => root.style.setProperty(name, Math.max(128, Math.floor(end - from)) + 'px');
        if (bar?.offsetHeight) room('--wc-results-room', bar.getBoundingClientRect().bottom);
        if (calendar?.offsetHeight) room('--wc-calendar-room', calendar.getBoundingClientRect().top);
    });
    for (const element of [chat, bar, calendar]) if (element) observer.observe(element);
    return () => observer.disconnect();
}

const componentOf = (element: Element) => element.closest('[wire\\:id]');

/** A page can hold several chats and lists: only the events of this one count. */
const fromSame = (root: Element, event: Event) =>
    (event.target instanceof Element ? componentOf(event.target) : null) === componentOf(root);

/** What both searches add to their own state: results, paging, keys and dates. */
function finder() {
    const results = latest();
    const marks = latest();
    let timer: number | undefined;
    let observer: IntersectionObserver | undefined;

    const state = {
        q: '',
        type: '',
        /** The single day of a period that starts and ends on it. */
        date: '',
        since: '',
        until: '',
        preset: '',
        period: false,
        calendar: false,
        month: monthOf(new Date()),
        marked: null as string[] | null,
        firstMonth: null as string | null,
        items: [] as Found[],
        total: null as number | null,
        more: false,
        next: null as number | string | null,
        active: 0,
        searched: false,
        loading: false,
        error: false,
        pending: false,
    };

    type State = typeof state & {
        $root: HTMLElement;
        $refs: Record<string, HTMLElement>;
        $nextTick(callback: Stop): void;
        criteria(): Params | null;
        found(): void;
        run(): Promise<void>;
        loadMore(): Promise<void>;
        watchEnd(): void;
        move(delta: number): void;
        setDates(since: string, until: string, preset?: string): void;
        loadDays(): Promise<void>;
        clearDates(): void;
        pickDay(date: string): void;
    };

    const methods = {
        stopFinding(this: State) {
            clearTimeout(timer);
            results.stop();
            marks.stop();
            observer?.disconnect();
        },
        typed(this: State) {
            clearTimeout(timer);
            this.pending = true;
            timer = window.setTimeout(() => void this.run(), 300);
        },
        /** Drops the answers that are on the way and what was found. */
        forget(this: State) {
            clearTimeout(timer);
            results.stop();
            Object.assign(this, { items: [], total: null, more: false, next: null, active: 0, searched: false, loading: false, error: false, pending: false });
        },
        setType(this: State, type: string) {
            this.type = this.type === type ? '' : type;
            void this.run();
        },
        clearText(this: State) {
            this.q = '';
            (this.$refs.input as HTMLInputElement | undefined)?.focus();
            void this.run();
        },
        async run(this: State) {
            clearTimeout(timer);
            this.pending = false;
            const signal = results.next();
            const params = this.criteria();
            if (!params) {
                Object.assign(this, { items: [], total: null, more: false, next: null, active: 0, searched: false, loading: false, error: false });

                return;
            }
            // What stands, an empty result too, stays until the answer; a failure does not say "nothing found".
            if (this.error) this.searched = false;
            Object.assign(this, { loading: true, error: false });
            try {
                const answer = await ask<Answer>(this.$root.dataset.url!, params, signal);
                Object.assign(this, { items: answer.items, more: answer.more, next: answer.next, total: answer.total, active: 0, searched: true, loading: false });
                this.found();
                // A page can hold nothing the reader may see and still not be the last.
                if (!answer.items.length && answer.more) await this.loadMore();
                this.watchEnd();
            } catch {
                if (!signal.aborted) Object.assign(this, { items: [], total: null, more: false, searched: true, loading: false, error: true });
            }
        },
        async loadMore(this: State) {
            if (!this.more || this.loading || this.next === null) return;
            const params = this.criteria();
            if (!params) return;
            const signal = results.next();
            Object.assign(this, { loading: true, error: false });
            try {
                let added = 0;
                while (!added && this.more && this.next !== null) {
                    const answer = await ask<Answer>(this.$root.dataset.url!, { ...params, before: this.next }, signal);
                    added = answer.items.length;
                    Object.assign(this, { items: this.items.concat(answer.items), more: answer.more, next: answer.next });
                }
                this.loading = false;
                this.watchEnd();
            } catch {
                if (!signal.aborted) Object.assign(this, { loading: false, error: true });
            }
        },
        retry(this: State) {
            this.error = false;
            if (!this.items.length) this.searched = false;
            void (this.items.length ? this.loadMore() : this.run());
        },
        /** Loads the next page once the end of the list comes into view. */
        watchEnd(this: State) {
            if (typeof IntersectionObserver === 'undefined') return;
            this.$nextTick(() => {
                const end = this.$refs.more;
                if (!end) return;
                observer ??= new IntersectionObserver((entries) => {
                    if (!this.error && entries.some((entry) => entry.isIntersecting)) void this.loadMore();
                });
                // Watching again reports an end that is still in view after a page.
                observer.unobserve(end);
                observer.observe(end);
            });
        },
        move(this: State, delta: number) {
            if (!this.items.length) return;
            const next = Math.max(0, this.active + delta);
            if (next >= this.items.length) {
                void this.loadMore();

                return;
            }
            this.active = next;
            this.$nextTick(() => this.$root.querySelector(`[data-row="${next}"]`)?.scrollIntoView({ block: 'nearest' }));
        },
        /** A heading stands before the first result of each day. */
        startsDay(this: State, index: number): boolean {
            return this.items[index]?.day !== this.items[index - 1]?.day;
        },
        removed(this: State, ids: number[]) {
            const kept = this.items.filter((item) => !ids.includes(item.id));
            if (this.total !== null) this.total -= this.items.length - kept.length;
            this.items = kept;
            this.active = Math.min(this.active, Math.max(0, kept.length - 1));
        },
        countText(this: State): string {
            if (!this.searched || this.error || !this.items.length) return '';

            return this.$root.dataset.results?.replace(':count', this.total === null
                ? this.items.length + (this.more ? '+' : '')
                : String(this.total)) ?? '';
        },

        setDates(this: State, since: string, until: string, preset = '') {
            if (since && until && since > until) [since, until] = [until, since];
            Object.assign(this, { since, until, preset, date: since === until ? since : '' });
            if (since || until) this.month = (since || until).slice(0, 7);
        },
        choosePreset(this: State, name: string) {
            const [since, until] = this.preset === name ? ['', ''] : presetRange(name);
            this.setDates(since, until, this.preset === name ? '' : name);
            this.calendar = false;
            void this.run();
        },
        choosePeriod(this: State, period: boolean) {
            this.period = period;
        },
        rangePicked(this: State, range: { since: string; until: string }) {
            this.setDates(range.since, range.until);
            this.calendar = false;
            void this.run();
        },
        typedDate(this: State, end: 'since' | 'until' | 'day', value: string) {
            // A browser reports a year that is still being typed, such as 0002.
            if (value && value < '1970') return;
            // One typed day goes where a day of the calendar goes.
            if (end === 'day') {
                if (value) this.pickDay(value);
                else this.clearDates();

                return;
            }
            this.period = true;
            this.setDates(end === 'since' ? value : this.since, end === 'until' ? value : this.until);
            void this.run();
        },
        clearDates(this: State) {
            this.setDates('', '');
            void this.run();
        },
        async loadDays(this: State) {
            const signal = marks.next();
            this.marked = null;
            try {
                const answer = await ask<Days>(this.$root.dataset.url!, { mode: 'days', month: this.month }, signal);
                this.marked = answer.days;
                this.firstMonth = answer.first ?? this.firstMonth;
            } catch {
                // Without marks every day can still be chosen.
            }
        },
        showMonth(this: State, month: string) {
            this.month = month;
            void this.loadDays();
        },
        dateText(this: State): string {
            const write = dateFormat({ dateStyle: 'medium' });
            const format = (date: string) => write(new Date(date + 'T00:00'));
            if (!this.since && !this.until) return '';
            if (this.since === this.until) return format(this.since);

            return (this.since ? format(this.since) : '…') + ' – ' + (this.until ? format(this.until) : '…');
        },
    };

    return { ...state, ...methods };
}

/** Search of the open chat: results, sender, type and dates. */
export function wirechatSearch() {
    const extra = latest();
    let stop: Stop | undefined;
    let sized: Stop | undefined;
    const base = finder();

    return component()({
        ...base,
        open: false,
        sender: null as Sender | null,
        senders: [] as Sender[],
        picking: false,
        member: '',
        index: 0,
        listed: false,
        /** Published copies of the older search bar allow only these days: all of them. */
        days: null as string[] | null,

        get today(): string {
            return iso(new Date());
        },
        init() {
            sized = fitToChat(this.$root);
            const chat = this.$root.closest?.('[wire\\:id]');
            if (!chat) return;
            stop = onMessagesRemoved(chat, (ids) => {
                this.removed(ids);
                this.index = Math.min(this.index, Math.max(0, this.items.length - 1));
            });
        },
        destroy() {
            this.stopFinding();
            extra.stop();
            sized?.();
            stop?.();
        },
        criteria(): Params | null {
            if (!this.q.trim() && !this.sender && !this.type && !this.since && !this.until) return null;

            return { q: this.q.trim(), type: this.type, sender: this.sender?.id, since: this.since, until: this.until };
        },
        found() {
            this.index = 0;
            this.listed = true;
            this.calendar = false;
        },
        mine(event: Event): boolean {
            return fromSame(this.$root, event);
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
            this.forget();
            extra.stop();
            this.setDates('', '');
            Object.assign(this, { open: false, calendar: false, picking: false, listed: false, q: '', type: '', period: false, sender: null, index: 0 });
        },
        escape() {
            if (this.picking) this.picking = false;
            else if (this.calendar) this.calendar = false;
            else this.close();
        },
        enter() {
            if (this.pending) return void this.run();
            if (this.listed && this.items[this.active]) this.choose(this.active);
            else void this.step(1);
        },
        arrow(delta: number) {
            if (this.listed) this.move(delta);
            else if (this.items.length) this.listed = true;
        },
        jump(index: number) {
            const item = this.items[index];
            if (!item) return;
            this.index = this.active = index;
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
            if (!this.searched || this.error) return '';
            if (!this.items.length) return this.loading && this.more ? '' : this.$root.dataset.none!;

            return this.$root.dataset.counter!.replace(':current', String(this.index + 1)).replace(':total', String(this.total ?? this.items.length));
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
            this.month = this.since && !at ? this.since.slice(0, 7) : monthOf(Number.isNaN(date.getTime()) ? new Date() : date);
            this.open = true;
            this.calendar = true;
            this.picking = false;
            void this.loadDays();
        },
        toggleCalendar() {
            if (this.calendar) this.calendar = false;
            else this.openCalendar();
        },
        clearDate() {
            this.clearDates();
        },
        pickDay(date: string) {
            void this.goTo(date);
        },
        // With something searched for, the day narrows it; alone it is a place to go.
        async goTo(date: string) {
            if (this.q.trim() || this.sender || this.type) {
                this.setDates(date, date);
                this.calendar = false;
                void this.run();

                return;
            }
            const signal = extra.next();
            try {
                const answer = await ask<{ id: number | null }>(this.$root.dataset.url!, { mode: 'day', date }, signal);
                this.calendar = false;
                if (answer.id !== null) showMessage(this.$root.dataset.conversation!, answer.id);
                // Nothing on that day or later: say so instead of only closing.
                else Object.assign(this, { listed: true, items: [], more: false, total: 0, searched: true, error: false });
            } catch {
                if (!signal.aborted) Object.assign(this, { calendar: false, listed: true, items: [], searched: true, error: true });
            }
        },
    });
}

/** Search of all chats, in a dialog of the chat list. */
export function wirechatGlobalSearch() {
    let release: Stop | undefined;
    /** Results stay while their dialog fades out, a little longer than the fade of the stylesheet. */
    let clearing: number | undefined;
    const base = finder();

    return component()({
        ...base,

        get today(): string {
            return iso(new Date());
        },
        destroy() {
            this.stopFinding();
            clearTimeout(clearing);
            release?.();
        },
        /** Empties what the last visit left, once it can no longer be seen. */
        clear() {
            clearTimeout(clearing);
            clearing = undefined;
            this.forget();
            this.calendar = false;
        },
        criteria(): Params | null {
            if (!this.q.trim() && !this.type && !this.since && !this.until) return null;

            return { q: this.q.trim(), type: this.type, since: this.since, until: this.until };
        },
        found() {
            this.calendar = false;
        },
        pickDay(date: string) {
            this.pickDate(date);
        },
        pickDate(date: string) {
            this.setDates(date, date);
            this.calendar = false;
            void this.run();
        },
        toggleCalendar() {
            this.calendar = !this.calendar;
            if (!this.calendar) return;
            this.month = this.since ? this.since.slice(0, 7) : monthOf(new Date());
            void this.loadDays();
        },
        get dateLabel(): string {
            return this.dateText();
        },
        // Only the button of this list: a page can hold a full list and a widget.
        requested(event: CustomEvent<{ q: string }>) {
            if (fromSame(this.$root, event)) this.show(event.detail.q);
        },
        show(query: string) {
            const dialog = this.$refs.dialog as HTMLDialogElement;
            if (dialog.open) return;
            if (clearing !== undefined) this.clear();
            dialog.showModal();
            release = addLayer(this.$root, () => this.close());
            if (query) this.q = query;
            (this.$refs.input as HTMLInputElement | undefined)?.focus();
            void this.run();
        },
        close() {
            (this.$refs.dialog as HTMLDialogElement).close();
        },
        closed() {
            // Nothing on the way may change what is fading out.
            this.stopFinding();
            clearing = window.setTimeout(() => this.clear(), 200);
            release?.();
            release = undefined;
        },
        /** Escape closes the dates before the dialog. */
        cancelled(event: Event) {
            if (!this.calendar) return;
            event.preventDefault();
            this.calendar = false;
        },
        closeOnBackdrop,
        enter() {
            if (this.pending) return void this.run();
            this.choose(this.active);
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
