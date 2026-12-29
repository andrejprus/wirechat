// What an open page asks the server when the live connection does not tell it.
// One request serves the chat and the list of a panel together, and says who is
// typing in them.
import { component, type Stop } from './alpine';
import { watchConnection } from './connection';
import { disposer } from './disposer';
import type { TypingAnswer } from './presence';

/** The longest pause after answers that failed. */
const slowest = 60_000;
/** The longest pause while nothing new comes and nothing tells. */
const quietest = 30_000;
/**
 * Shorter pauses for the first ten quiet minutes of a page that has no live
 * connection at all: asking is then the only way an answer arrives.
 */
const patientChat = 8_000;
const patientList = 16_000;
/** A request that gets no answer is given up. */
const patience = 20_000;
/** A page shown again settles what can be seen of it before it asks. */
const settle = 250;
/** A socket may take a few seconds to connect or to come back. */
const grace = 5_000;
/** The look around while the live connection tells: a publish can fail on the way. */
const safety = 60_000;
const calmSafety = 180_000;
/** A digest that would be due this soon goes with a question about typing. */
const soon = 1_000;
/** A question about typing alone is given up sooner: the next one follows. */
const typingPatience = 8_000;
/** The most chats one question names (ChangesController). */
const typingMost = 60;

interface Watched {
    /** How often to ask while nothing tells and something happens. */
    every: number;
    /** The open chat; otherwise the chat list, or what changes with it. */
    chat?: boolean;
    /** Reads again what the component shows. */
    changed: () => Promise<unknown>;
}

interface Watcher extends Watched {
    root: HTMLElement;
    url: string;
    /** No live connection will ever tell it: the panel does not broadcast, or the page has none. */
    alone: boolean;
    /** The digest of what the component shows. */
    known: string;
    /** Every channel it hears from is joined. */
    live: boolean;
    /** Since when no live connection tells it; never, while one does. */
    untold: number;
    /** Something may have been missed: read again whatever the digest says. */
    owed: boolean;
    refused: boolean;
    /** Kept apart: an answer that arrives says nothing about a read that fails. */
    unanswered: number;
    unread: number;
    due: number;
}

interface Answer {
    digest?: unknown;
    list?: unknown;
    refused?: unknown;
    typing?: unknown;
}

/** The chats to ask about who is typing in, and the presence scope that shows them. */
interface Untold {
    scope: string;
    ids: string[];
    /** One of them is the open chat. */
    chat: boolean;
}

const hubs = new Map<string, Hub>();
const unavailable = [403, 404, 423];

/** A list behind the open chat on a phone, or a closed widget, is not. */
const onScreen = (watcher: Watcher) => watcher.root.isConnected && watcher.root.getClientRects().length > 0;

/**
 * The read of one component. It may throw, or give no promise when the component
 * is on its way out: either is a failed read, and the others are asked all the same.
 */
function attempt(watcher: Watched): Promise<unknown> {
    return new Promise((resolve, reject) => {
        const read = watcher.changed() as Promise<unknown> | undefined;
        if (read) read.then(resolve, reject);
        else reject();
    });
}

/** The watchers of one panel, which share its requests. */
class Hub {
    readonly #key: string;
    readonly #watchers = new Set<Watcher>();
    readonly #stops = disposer();
    #timer: number | undefined;
    #asking: AbortController | undefined;
    /** When the last answer came; a page just opened has been told. */
    #asked = Date.now();
    /** When something last happened: news, or the person at work. */
    #lively = Date.now();
    /** When to ask next who is typing; without end while that is on its way. */
    #typingDue = Date.now() + settle;
    #typingFailed = 0;

    constructor(key: string) {
        this.#key = key;
        const shown = () => this.#hurry(settle);
        this.#stops.on(document, 'visibilitychange', () => {
            if (document.visibilityState === 'visible') shown();
            else this.#pause();
        });
        this.#stops.on(window, 'online', () => {
            for (const watcher of this.#watchers) watcher.unanswered = 0;
            this.#typingFailed = 0;
            shown();
        });
        this.#stops.on(window, 'focus', () => {
            if (Date.now() - this.#asked > 15_000) return shown();
            this.#typingDue = Math.min(this.#typingDue, Date.now() + settle);
            this.#schedule();
        });
        this.#stops.on(document, 'submit', event => {
            // A question answered after the sign-out could bring the signed-in session back.
            if (!event.defaultPrevented && event.target instanceof HTMLFormElement
                && event.target.hasAttribute('data-wc-sign-out')) this.#dispose();
        });
        const stirred = () => this.#stirred();
        for (const type of ['keydown', 'pointerdown', 'input']) {
            this.#stops.on(document, type, stirred, { capture: true, passive: true });
        }
    }

    add(watcher: Watcher) {
        this.#watchers.add(watcher);
        this.#schedule();
    }

    remove(watcher: Watcher) {
        this.#watchers.delete(watcher);
        if (this.#watchers.size) return this.#schedule();
        this.#dispose();
    }

    /** Within `delay` at the latest. */
    hurry(watcher: Watcher, delay: number) {
        watcher.due = Math.min(watcher.due, Date.now() + delay);
        this.#schedule();
    }

    /** All of them after `delay`, also the overdue: the page settles first. */
    #hurry(delay: number) {
        for (const watcher of this.#watchers) watcher.due = Date.now() + delay;
        this.#typingDue = Date.now() + delay;
        this.#schedule();
    }

    #stirred() {
        const now = Date.now();
        const slowed = now - this.#lively > 60_000;
        this.#lively = now;
        if (!slowed) return;
        for (const watcher of this.#watchers) {
            if (!watcher.live || watcher.owed) watcher.due = Math.min(watcher.due, now + watcher.every);
        }
        this.#typingDue = Math.min(this.#typingDue, now + 2_000);
        this.#schedule();
    }

    /** The chats whose typing is shown and that no live connection tells of; the open one first. */
    #untold(): Untold | undefined {
        const now = Date.now();
        const ids = new Set<string>();
        let scope: string | undefined;
        let chat = false;
        const watchers = Array.from(this.#watchers).sort((a, b) => Number(b.chat ?? false) - Number(a.chat ?? false));

        for (const watcher of watchers) {
            // A socket that has just dropped, or is still connecting, is given a moment.
            if (watcher.live || watcher.refused || now - watcher.untold < grace || !onScreen(watcher)) continue;
            for (const element of watcher.root.querySelectorAll<HTMLElement>('[data-wc-typing]')) {
                const id = element.dataset.wcTyping;
                if (!id || ids.size >= typingMost) continue;
                scope ??= watcher.root.closest<HTMLElement>('[data-wc-presence-scope]')?.dataset.wcPresenceScope;
                ids.add(id);
                chat ||= Boolean(watcher.chat);
            }
        }

        return scope && ids.size ? { scope, ids: [...ids], chat } : undefined;
    }

    /**
     * How long until who is typing is asked by itself; never, where the other
     * questions, which all ask it too, are often enough.
     */
    #typingPace(chat: boolean) {
        // A window beside the one in use is looked at too, but asks less; a phone has none.
        const aside = !document.hasFocus() && !window.matchMedia?.('(pointer: coarse)').matches;
        const quiet = Date.now() - this.#lively;
        let wait: number;
        if (!chat) {
            if (quiet >= 120_000) return Infinity;
            wait = 5_000;
        } else if (quiet < 120_000) wait = aside ? 4_000 : 2_000;
        else if (quiet < 600_000) wait = 4_000;
        else if (aside) return Infinity;
        else wait = 10_000;

        return this.#typingFailed ? Math.min(wait * 2 ** this.#typingFailed, slowest) : wait;
    }

    #pace(watcher: Watcher) {
        const quiet = Date.now() - this.#lively;
        let wait: number;
        if (watcher.live && !watcher.owed) wait = quiet < 600_000 ? safety : calmSafety;
        else {
            const slower = quiet < 60_000 ? 1 : quiet < 180_000 ? 2 : quiet < 600_000 ? 4 : 8;
            const longest = !watcher.alone || quiet >= 600_000 ? quietest : watcher.chat ? patientChat : patientList;
            wait = Math.min(watcher.every * slower, longest);
        }
        const failed = Math.max(watcher.unanswered, watcher.unread);

        return failed ? Math.min(Math.max(wait, watcher.every * 2 ** failed), slowest) : wait;
    }

    #pause() {
        clearTimeout(this.#timer);
        this.#asking?.abort();
        this.#asking = undefined;
    }

    #dispose() {
        this.#pause();
        this.#watchers.clear();
        this.#stops.dispose();
        if (hubs.get(this.#key) === this) hubs.delete(this.#key);
    }

    #schedule() {
        clearTimeout(this.#timer);
        if (this.#asking || !this.#watchers.size || document.visibilityState !== 'visible') return;

        const untold = this.#untold();
        const typing = untold && this.#typingPace(untold.chat) !== Infinity ? this.#typingDue : Infinity;
        const next = Math.min(typing, ...Array.from(this.#watchers, watcher => watcher.due));
        // Without end for one whose question was given up: it is named again when the page shows.
        if (next === Infinity) return;
        this.#timer = window.setTimeout(() => void this.#ask(), Math.max(next - Date.now(), 0));
    }

    async #ask() {
        if (this.#asking || document.visibilityState !== 'visible') return;

        const now = Date.now();
        const seen = Array.from(this.#watchers).filter(watcher => {
            const visible = onScreen(watcher);
            if (!visible && watcher.due <= now) watcher.due = now + watcher.every;
            return visible;
        });
        const untold = this.#untold();
        const typingNow = untold !== undefined && this.#typingDue <= now && this.#typingPace(untold.chat) !== Infinity;
        const overdue = seen.filter(watcher => watcher.due <= now + (typingNow ? soon : 0));
        if (!overdue.length && !typingNow) return this.#schedule();

        // One that would come soon anyway goes along, so that two of the same pace share one request.
        // Soon is measured by the quickest too: a slower one is not asked at its pace.
        const quickest = Math.min(...overdue.map(watcher => this.#pace(watcher)));
        const due = seen.filter(watcher => watcher.due <= now + Math.min(this.#pace(watcher), quickest) / 2);
        const chat = due.find(watcher => watcher.chat && watcher.due <= now) ?? due.find(watcher => watcher.chat);
        // None where nothing but typing is due.
        const served = overdue.length ? due.filter(watcher => !watcher.chat || watcher.url === chat?.url) : [];
        const lists = served.some(watcher => !watcher.chat);
        let url = chat && served.length ? chat.url + (lists ? '?list=1' : '') : served[0]?.url ?? `${this.#key}?digest=0`;
        if (untold) url += `${url.includes('?') ? '&' : '?'}typing=${untold.ids.join(',')}`;

        const request = this.#asking = new AbortController();
        // What hurries one of them while the answer is on its way still counts after it: the answer
        // may be older than a channel that was joined meanwhile.
        for (const watcher of served) watcher.due = Infinity;
        if (untold) this.#typingDue = Infinity;
        const given = window.setTimeout(() => request.abort(), served.length ? patience : typingPatience);
        let status = 0;
        let answer: Answer = {};
        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                cache: 'no-store',
                // Named as a script's request, so that it never becomes the session's previous page.
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: request.signal,
            });
            status = response.status;
            if (response.ok) answer = await response.json() as Answer;
        } catch {
            // Offline, or given up: asked again later.
        } finally {
            clearTimeout(given);
        }

        // The page was hidden or left while the answer was on its way.
        if (this.#asking !== request) return;
        this.#asking = undefined;
        if (served.length) this.#asked = Date.now();
        // Signed out. The next thing the person does says so.
        if (status === 401 || status === 419) return this.#dispose();

        for (const watcher of served) {
            if (!this.#watchers.has(watcher)) continue;
            const digest = watcher.chat || !chat ? answer.digest : answer.list;
            const refusal = watcher.chat && typeof answer.refused === 'number' ? answer.refused : status;

            if (typeof digest === 'string') {
                watcher.unanswered = 0;
                watcher.refused = false;
                this.#read(watcher, digest);
            } else {
                watcher.unanswered++;
                // Removed, or locked behind its PIN: one read shows what is left.
                if (!watcher.refused && unavailable.includes(refusal)) {
                    watcher.refused = true;
                    attempt(watcher).catch(() => {});
                }
            }
            watcher.due = Math.min(watcher.due, Date.now() + this.#pace(watcher));
        }

        if (untold) this.#heard(untold, answer.typing, now);
        this.#schedule();
    }

    /** Hands who is typing to presence.ts and sets when to ask again. */
    #heard({ scope, ids, chat }: Untold, typing: unknown, asked: number) {
        const answered = typeof typing === 'object' && typing !== null;
        this.#typingFailed = answered ? 0 : this.#typingFailed + 1;
        if (answered && Object.keys(typing).length) this.#lively = Date.now();

        const pace = this.#typingPace(chat);
        // Counted from the question, with a pause after a slow answer.
        this.#typingDue = pace === Infinity ? asked : Math.max(asked + pace, Date.now() + pace / 2);
        if (!answered) return;

        window.dispatchEvent(new CustomEvent<TypingAnswer>('wirechat-typing', { detail: {
            scope, asked: ids, since: asked, typing: typing as TypingAnswer['typing'],
            holds: pace === Infinity ? 12_000 : Math.max(6_000, pace + 4_000),
        } }));
    }

    #read(watcher: Watcher, digest: string) {
        const { known: before, owed } = watcher;
        if (!owed && digest === before) {
            watcher.unread = 0;
            return;
        }

        if (digest !== before) {
            this.#lively = Date.now();
            // For the sound of a new message (alert-watch.ts).
            window.dispatchEvent(new Event('wirechat-news'));
        }
        watcher.known = digest;
        watcher.owed = false;
        attempt(watcher).then(() => { watcher.unread = 0; }, () => {
            // Still owed: the next answer reads again.
            watcher.known = before;
            watcher.owed = owed;
            watcher.unread++;
            this.hurry(watcher, this.#pace(watcher));
        });
    }
}

/**
 * For a component whose root says where to ask. While the page is visible and
 * the root is on screen, `changed` is called when the digest of what the root
 * shows is no longer the one of the server. While every channel the root names
 * is joined that is looked at rarely; without them every `every` milliseconds,
 * slower while nothing happens. Returns what stops it, or nothing when the root
 * gives no address.
 */
export function watchChanges(root: HTMLElement, watched: Watched): Stop | undefined {
    const url = root.dataset?.wcChanges;
    if (!url) return;

    // A chat's address ends in its id; without it, it is the list's.
    const key = watched.chat ? url.slice(0, url.lastIndexOf('/')) : url;
    let hub = hubs.get(key);
    if (!hub) hubs.set(key, hub = new Hub(key));

    const channels = root.dataset.wcChannels?.split(' ').filter(Boolean) ?? [];
    const alone = !channels.length || !window.Echo;
    const watcher: Watcher = {
        ...watched,
        root,
        url,
        alone,
        // Without the digest of what was rendered, the first answer reads once.
        known: root.dataset.wcDigest ?? '',
        live: false,
        untold: Date.now() - (alone ? grace : 0),
        owed: false,
        refused: false,
        unanswered: 0,
        unread: 0,
        due: Date.now() + (alone ? watched.every : grace),
    };
    const owner = hub;
    owner.add(watcher);

    const stopListening = watchConnection(channels, {
        joined(again) {
            watcher.live = true;
            watcher.untold = Infinity;
            watcher.owed ||= again;
            owner.hurry(watcher, settle);
        },
        lost(refused) {
            watcher.live = false;
            watcher.untold = Math.min(watcher.untold, Date.now());
            owner.hurry(watcher, refused ? settle : grace);
        },
    });

    return () => {
        stopListening();
        owner.remove(watcher);
    };
}

/** For a window of what changes with the chat list, such as the message requests: it is told `event`. */
export function wirechatListChanges(event: string) {
    let stop: Stop | undefined;

    return component<{ $call(method: string, ...params: unknown[]): Promise<unknown> }>()({
        init() {
            // The call Livewire makes for an event, sent by hand: its promise tells a failed read,
            // which is then owed, and the server knows it by the event's name.
            stop = watchChanges(this.$el, { every: 8000, changed: () => this.$wire.$call('__dispatch', event, {}) });
        },
        destroy() {
            stop?.();
        },
    });
}
