// What an open page asks the server when the live connection does not tell it.
// One request serves the chat and the list of a panel together.
import { component, type Stop } from './alpine';
import { watchConnection } from './connection';
import { disposer } from './disposer';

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
}

const hubs = new Map<string, Hub>();
const unavailable = [403, 404, 423];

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

    constructor(key: string) {
        this.#key = key;
        const shown = () => this.#hurry(settle);
        this.#stops.on(document, 'visibilitychange', () => {
            if (document.visibilityState === 'visible') shown();
            else this.#pause();
        });
        this.#stops.on(window, 'online', () => {
            for (const watcher of this.#watchers) watcher.unanswered = 0;
            shown();
        });
        this.#stops.on(window, 'focus', () => { if (Date.now() - this.#asked > 15_000) shown(); });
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
        this.#schedule();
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

        const next = Math.min(...Array.from(this.#watchers, watcher => watcher.due));
        // Without end for one whose question was given up: it is named again when the page shows.
        if (next === Infinity) return;
        this.#timer = window.setTimeout(() => void this.#ask(), Math.max(next - Date.now(), 0));
    }

    async #ask() {
        if (this.#asking || document.visibilityState !== 'visible') return;

        const now = Date.now();
        // A list behind the open chat on a phone, or a closed widget: nobody sees it.
        const seen = Array.from(this.#watchers).filter(watcher => {
            const visible = watcher.root.isConnected && watcher.root.getClientRects().length > 0;
            if (!visible && watcher.due <= now) watcher.due = now + watcher.every;
            return visible;
        });
        const overdue = seen.filter(watcher => watcher.due <= now);
        if (!overdue.length) return this.#schedule();

        // One that would come soon anyway goes along, so that two of the same pace share one request.
        // Soon is measured by the quickest too: a slower one is not asked at its pace.
        const quickest = Math.min(...overdue.map(watcher => this.#pace(watcher)));
        const due = seen.filter(watcher => watcher.due <= now + Math.min(this.#pace(watcher), quickest) / 2);
        const chat = due.find(watcher => watcher.chat && watcher.due <= now) ?? due.find(watcher => watcher.chat);
        const served = due.filter(watcher => !watcher.chat || watcher.url === chat?.url);
        const lists = served.some(watcher => !watcher.chat);
        const url = chat ? chat.url + (lists ? '?list=1' : '') : served[0]!.url;

        const request = this.#asking = new AbortController();
        // What hurries one of them while the answer is on its way still counts after it: the answer
        // may be older than a channel that was joined meanwhile.
        for (const watcher of served) watcher.due = Infinity;
        const given = window.setTimeout(() => request.abort(), patience);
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
        this.#asked = Date.now();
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

        this.#schedule();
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
            watcher.owed ||= again;
            owner.hurry(watcher, settle);
        },
        lost(refused) {
            watcher.live = false;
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
