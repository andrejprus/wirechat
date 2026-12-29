import { component, type Stop } from './alpine';
import { disposer } from './disposer';
import { timeZone } from './locale';

interface PresenceConfig {
    beat: string;
    typing: string;
    token: string;
    /** Off when the viewer does not show others what they are typing. */
    sharesActivity?: boolean;
    channel: string | null;
    events: { typing: string; presence: string; receipts: string; message: string };
    actions: Record<string, string>;
    named: Record<string, string>;
    many: Record<string, string>;
}

interface Status {
    online: boolean;
    text: string;
}

/** Unix times of the viewer's newest own message that got that far. */
interface Receipt {
    delivered: number | null;
    read: number | null;
}

const TICKS = ['sent', 'delivered', 'read'];

interface Actor {
    name: string;
    action: string;
    timer: number;
    /** When this page last heard of it. */
    heard: number;
}

interface TypingPayload {
    conversation_id: string;
    actor: string;
    name: string;
    action: string;
    at: number;
}

/** What changes.ts read of the chats a page shows, where no live connection tells. */
export interface TypingAnswer {
    scope: string;
    /** The chats it asked about. Of each, whoever the answer does not name has stopped. */
    asked: string[];
    /** When that was: what the socket tells after it is newer than the answer. */
    since: number;
    typing: Record<string, Omit<TypingPayload, 'conversation_id'>[] | undefined>;
    /** How long what it says holds: past the next question. */
    holds: number;
}

const BEAT_MS = 20_000;
/** A signal is repeated while the activity lasts and forgotten when it stops coming. */
const REPEAT_MS = 2_500;
/** Longer than REPEAT_MS + IDLE_MS, or pauses between keys would make it flicker. */
const EXPIRE_MS = 6_000;
const IDLE_MS = 2_500;
// Bound the history of expired and cancelled hints used to reject late duplicates.
const RECENT_HINTS = 1024;
const TARGETS = '[data-wc-status], [data-wc-online], [data-wc-typing], [data-wc-tick]';

const hubs = new Map<string, Hub>();

function random() {
    return Array.from(crypto.getRandomValues(new Uint8Array(12)), byte => byte.toString(16).padStart(2, '0')).join('');
}

function scopeOf(element: Element) {
    return element.closest<HTMLElement>('[data-wc-presence-scope]')?.dataset.wcPresenceScope;
}

/** A viewer can have different visibility in two panels on the same page. */
class Hub {
    #references = 0;
    readonly #tab = random();
    #statuses = new Map<string, Status>();
    #receipts = new Map<string, Receipt>();
    #typing = new Map<string, Map<string, Actor>>();
    #seen = new Map<string, number>();
    #asked = new Set<string>();
    readonly #stops = disposer();
    #unsubscribe: Stop | undefined;
    #timer: number | undefined;
    #soon: number | undefined;
    #frame: number | undefined;
    #teardown: number | undefined;
    #active = false;
    #shares = true;
    #heartbeat = 0;
    #outbox: Promise<unknown> = Promise.resolve();
    /** The newest signal that still waits for the one before it. */
    #waiting: string | undefined;

    #config: PresenceConfig;
    readonly #scope: string;

    constructor(config: PresenceConfig, scope: string) {
        this.#config = config;
        this.#scope = scope;
    }

    static acquire(config: PresenceConfig, element: HTMLElement) {
        const scope = scopeOf(element);
        if (!scope) return;

        let hub = hubs.get(scope);
        if (!hub) hubs.set(scope, hub = new Hub(config, scope));
        if (hub.#config.channel !== config.channel) hub.#stopListening();
        hub.#config = config;
        hub.#shares = config.sharesActivity !== false;
        clearTimeout(hub.#teardown);
        if (hub.#references++ === 0) {
            // Returning before the teardown: the answer that was on its way has
            // been dropped, and with it the next beat.
            if (hub.#stops.size === 0) hub.#start();
            else hub.#beatSoon();
        }
        if (config.channel && !hub.#unsubscribe) hub.#subscribe(config.channel);
        hub.#schedulePaint();

        return hub;
    }

    release() {
        if (!this.#stops.size) return;
        if (--this.#references > 0) return;
        this.#heartbeat++;
        this.#asked.clear();
        this.#statuses.clear();
        // Navigation and re-rendering mount the next component a moment later.
        this.#teardown = window.setTimeout(() => this.#stop(), 2_000);
    }

    send(conversation: string, action: string) {
        if (!this.#shares || !this.#stops.size) return;
        // A slow server is not owed the same signal twice.
        const signal = `${conversation}|${action}`;
        if (this.#waiting === signal) return;
        this.#waiting = signal;
        // In order, so that a late "typing" never follows its "cancel".
        this.#outbox = this.#outbox.then(() => {
            if (this.#waiting === signal) this.#waiting = undefined;

            return this.#stops.size ? this.#post(this.#config.typing, { conversation, action }) : undefined;
        }).catch(() => {});
    }

    #start() {
        this.#stops.on(document, 'visibilitychange', () => document.hidden ? this.#leave() : this.#beat());
        this.#stops.on(window, 'pagehide', () => this.#leave());
        this.#stops.on(window, 'pageshow', () => this.#beatSoon());
        this.#stops.on(window, 'wirechat-presence-refresh', () => this.#beatSoon());
        // The page read something new by itself, or heard of a message while hidden:
        // that it arrived is told at once.
        this.#stops.on(window, 'wirechat-news', () => this.#beatSoon());
        this.#stops.on<CustomEvent<number>>(window, 'wirechat-arrived', ({ detail }) => this.#arrived(detail));
        this.#stops.on<CustomEvent<TypingAnswer>>(window, 'wirechat-typing', ({ detail }) => {
            if (detail?.scope === this.#scope) this.#answered(detail);
        });
        this.#stops.on<CustomEvent<{ panel: string; viewer: string } | null>>(window, 'wc-panel-denied', ({ detail }) => {
            if (detail && this.#scope === `${detail.panel}:${detail.viewer}`) this.#stop(false);
        });
        this.#stops.on(document, 'submit', event => {
            // The logout response invalidates the session before pagehide fires.
            if (!event.defaultPrevented && event.target instanceof HTMLFormElement
                && event.target.hasAttribute('data-wc-sign-out')) this.#stop(false);
        });

        const observer = new MutationObserver(records => {
            const relevant = records.some(record => Array.from(record.addedNodes).some(node =>
                node instanceof Element && (node.matches(TARGETS) || node.querySelector(TARGETS) !== null)));
            if (relevant) this.#schedulePaint();
        });
        observer.observe(document.documentElement, { childList: true, subtree: true });
        this.#stops.add(() => observer.disconnect());

        this.#beatSoon();
    }

    #subscribe(name: string) {
        const channel = window.Echo?.private(name);
        if (!channel) return;
        const { events } = this.#config;
        const typed = (payload: TypingPayload) => this.#typed(payload);
        const changed = () => this.#beatSoon();
        const received = () => this.#received();
        channel.listen(events.typing, typed);
        channel.listen(events.presence, changed);
        // A page rendered before an update names no receipt events.
        if (events.receipts) channel.listen(events.receipts, changed);
        if (events.message) channel.listen(events.message, received);
        // Other components share the channel. Remove our handlers only.
        this.#unsubscribe = () => {
            channel.stopListening(events.typing, typed);
            channel.stopListening(events.presence, changed);
            if (events.receipts) channel.stopListening(events.receipts, changed);
            if (events.message) channel.stopListening(events.message, received);
        };
    }

    /** Getting the message is what "delivered" means, in the background too. */
    #received() {
        if (!document.hidden) return this.#beatSoon();
        this.#post(this.#config.beat, { tab: this.#tab, state: 'received' }).catch(() => {});
    }

    /** Every tab of a browser hears of it from the message sound: one of them says so. */
    #arrived(message: number) {
        const key = `wirechat-arrived:${this.#scope}`;
        try {
            if (Number(localStorage.getItem(key)) >= message) return;
            localStorage.setItem(key, String(message));
        } catch {
            // Without storage every tab says it for itself.
        }
        this.#received();
    }

    #stopListening() {
        this.#unsubscribe?.();
        this.#unsubscribe = undefined;
        this.#typing.forEach(actors => actors.forEach(actor => clearTimeout(actor.timer)));
        this.#typing.clear();
        this.#seen.clear();
    }

    #stop(reportAway = true) {
        if (!this.#stops.size) return;
        if (!reportAway) this.#active = false;
        this.#leave();
        clearTimeout(this.#teardown);
        clearTimeout(this.#soon);
        this.#soon = undefined;
        if (this.#frame !== undefined) cancelAnimationFrame(this.#frame);
        this.#frame = undefined;
        this.#stopListening();
        this.#statuses.clear();
        this.#paint();
        this.#stops.dispose();
        hubs.delete(this.#scope);
    }

    #targets(selector: string) {
        return Array.from(document.querySelectorAll<HTMLElement>(selector))
            .filter(element => scopeOf(element) === this.#scope);
    }

    #watchedIds() {
        const ids = this.#targets('[data-wc-status], [data-wc-online], [data-wc-tick]')
            .map(element => element.dataset.wcStatus || element.dataset.wcOnline || element.dataset.wcTick || '').filter(Boolean);
        return [...new Set(ids)].slice(0, 200);
    }

    #post(url: string, body: object) {
        return fetch(url, {
            method: 'POST',
            // Navigation can interrupt an active heartbeat just before the
            // away signal, or end a page before "cancel" left it. Let them finish.
            keepalive: true,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': this.#config.token,
                'X-Requested-With': 'XMLHttpRequest',
                ...(window.Echo?.socketId() ? { 'X-Socket-ID': window.Echo.socketId() as string } : {}),
            },
            body: JSON.stringify(body),
        });
    }

    #beatSoon() {
        if (this.#soon !== undefined) return;
        this.#soon = window.setTimeout(() => {
            this.#soon = undefined;
            this.#beat();
        }, 250);
    }

    async #beat() {
        clearTimeout(this.#timer);
        if (document.hidden || !this.#references || !this.#stops.size) return;

        // A later poll can observe a revocation while this one is still in flight.
        const request = ++this.#heartbeat;
        let wait = BEAT_MS;
        const watch = this.#watchedIds();
        this.#asked = new Set(watch);
        this.#active = true;

        try {
            const response = await this.#post(this.#config.beat, {
                tab: this.#tab,
                state: 'active',
                watch,
                timezone: timeZone(),
            });
            // Signed out, here or elsewhere: no further beat of this page can be accepted.
            if (response.status === 401 || response.status === 419) {
                if (request === this.#heartbeat) this.#stop(false);
                return;
            }
            const result = response.ok
                ? await response.json() as { statuses: Record<string, Status>; receipts?: Record<string, Receipt>; typing?: boolean } : null;
            if (request !== this.#heartbeat) return;

            if (result) this.#shares = result.typing !== false;
            this.#statuses.clear();
            if (!response.ok) wait = BEAT_MS * 3;
            for (const id of watch) {
                const status = result?.statuses[id];
                if (status) this.#statuses.set(id, status);
                const receipt = result?.receipts?.[id];
                if (receipt) this.#receipts.set(id, receipt);
            }
        } catch {
            if (request !== this.#heartbeat) return;
            this.#statuses.clear();
        }
        this.#paint();

        clearTimeout(this.#timer);
        if (!document.hidden && this.#stops.size > 0) this.#timer = window.setTimeout(() => this.#beat(), wait);
    }

    #leave() {
        this.#heartbeat++;
        clearTimeout(this.#timer);
        if (!this.#active) return;
        this.#active = false;
        this.#post(this.#config.beat, { tab: this.#tab, state: 'away' }).catch(() => {});
    }

    #answered({ asked, since, typing, holds }: TypingAnswer) {
        for (const conversation of asked) {
            const hints = typing[conversation] ?? [];
            const actors = this.#typing.get(conversation);
            actors?.forEach((actor, key) => {
                if (actor.heard >= since || hints.some(hint => hint.actor === key)) return;
                clearTimeout(actor.timer);
                actors.delete(key);
            });
            if (actors && !actors.size) this.#typing.delete(conversation);
            for (const hint of hints) this.#typed({ ...hint, conversation_id: conversation }, holds);
        }
        this.#paintTyping();
    }

    /** `holds` is given for what was asked for, where the same signal is read more than once. */
    #typed(payload: TypingPayload, holds?: number) {
        if (!this.#references || !this.#stops.size || !payload) return;
        const { conversation_id: conversation, actor, action, at, name } = payload;
        if (typeof conversation !== 'string' || !conversation || typeof actor !== 'string' || !actor
            || typeof name !== 'string' || !Number.isSafeInteger(at) || at <= 0
            || typeof action !== 'string' || (action !== 'cancel' && !Object.hasOwn(this.#config.actions, action))) return;

        const key = `${conversation}|${actor}`;
        const last = this.#seen.get(key) ?? 0;
        if (at < last || (at === last && action !== 'cancel' && holds === undefined)) return;
        this.#seen.delete(key);
        this.#seen.set(key, at);
        if (this.#seen.size > RECENT_HINTS) this.#seen.delete(this.#seen.keys().next().value!);

        const actors = this.#typing.get(conversation) ?? new Map<string, Actor>();
        const remove = () => {
            actors.delete(actor);
            if (!actors.size) this.#typing.delete(conversation);
        };
        clearTimeout(actors.get(actor)?.timer);
        remove();

        if (action !== 'cancel') {
            actors.set(actor, {
                name,
                action,
                heard: Date.now(),
                timer: window.setTimeout(() => {
                    remove();
                    this.#paintTyping();
                }, holds ?? EXPIRE_MS),
            });
            this.#typing.set(conversation, actors);
        }

        this.#paintTyping();
    }

    #typingText(conversation: string, group: boolean) {
        const actors = [...this.#typing.get(conversation)?.values() ?? []];
        const [first] = actors;
        if (!first) return '';
        if (actors.length > 1) return this.#config.many[actors.length] ?? this.#config.many['30'] ?? '';
        if (!group) return this.#config.actions[first.action] ?? '';

        return (this.#config.named[first.action] ?? '').replace(':name', () => first.name);
    }

    #schedulePaint() {
        if (this.#frame !== undefined) return;
        this.#frame = requestAnimationFrame(() => {
            this.#frame = undefined;
            this.#paint();
            const unknown = this.#watchedIds().some(id => !this.#asked.has(id));
            if (unknown) this.#beatSoon();
        });
    }

    #paint() {
        this.#targets('[data-wc-status]').forEach(element => {
            const status = this.#statuses.get(element.dataset.wcStatus ?? '');
            const text = status?.text ?? '';
            if (element.textContent !== text) element.textContent = text;
            element.toggleAttribute('data-online', Boolean(status?.online));
        });
        this.#targets('[data-wc-online]').forEach(element => {
            element.hidden = !this.#statuses.get(element.dataset.wcOnline ?? '')?.online;
        });
        // A tick only moves forward; the server renders the state it knows.
        this.#targets('[data-wc-tick]').forEach(element => {
            const receipt = this.#receipts.get(element.dataset.wcTick ?? '');
            const sent = Number(element.dataset.wcSent);
            if (!receipt || !sent) return;
            const state = receipt.read !== null && sent <= receipt.read ? 'read'
                : receipt.delivered !== null && sent <= receipt.delivered ? 'delivered' : 'sent';
            if (TICKS.indexOf(state) > TICKS.indexOf(element.dataset.state ?? 'sent')) element.dataset.state = state;
        });
        this.#paintTyping();
    }

    /** All a typing signal can change: they come far more often than the rest. */
    #paintTyping() {
        this.#targets('[data-wc-typing]').forEach(element => {
            const text = this.#typingText(element.dataset.wcTyping ?? '', element.dataset.wcGroup === '1');
            if (element.textContent !== text) element.textContent = text;
            element.hidden = text === '';
        });
    }
}

export function wirechatPresence(config: PresenceConfig) {
    let hub: Hub | undefined;

    return component()({
        init() {
            hub ??= Hub.acquire(config, this.$el);
        },
        destroy() {
            hub?.release();
            hub = undefined;
        },
    });
}

interface ComposerScope {
    stage?: string;
    kind?: string;
    sending?: boolean;
    transfer?: { field: string | null };
}

export function wirechatActivity(conversation: string) {
    let hub: Hub | undefined;
    let current: string | null = null;
    let repeat: number | undefined;
    let idle: number | undefined;
    let sentAt = 0;
    let media = 'photo';
    /** The text on its way to the server. It stays in the field until the answer. */
    let submitted: string | undefined;
    const stops = disposer();

    function set(action: string | null) {
        clearTimeout(idle);
        if (action === null) {
            clearInterval(repeat);
            if (current !== null) hub?.send(conversation, 'cancel');
            current = null;
            return;
        }
        if (action === current && Date.now() - sentAt < REPEAT_MS) return;
        current = action;
        sentAt = Date.now();
        hub?.send(conversation, action);
    }

    /** Recording and uploading go on without keystrokes. */
    function keep(action: string) {
        if (current === action) return;
        clearInterval(repeat);
        set(action);
        repeat = window.setInterval(() => {
            sentAt = 0;
            set(action);
        }, REPEAT_MS);
    }

    function chosen(files: ArrayLike<File> | null | undefined) {
        media = Array.from(files ?? []).some(file => file.type.startsWith('video/')) ? 'video_upload' : 'photo';
    }

    return component<unknown, ComposerScope>()({
        init() {
            if (stops.size) return;
            // The chat root owns polling and subscriptions. Attaching the
            // composer must not acquire a second copy of the configuration.
            const scope = scopeOf(this.$el);
            hub = scope ? hubs.get(scope) : undefined;
            const composer = this.$el.closest('[data-wc-composer]');
            if (!hub || !composer) return;

            const listen = <E extends Event>(type: string, listener: (event: E) => void) =>
                stops.on(composer, type, listener, { capture: true });
            const message = (event: Event) => event.target instanceof HTMLTextAreaElement && event.target.name === 'message'
                ? event.target : null;

            listen('input', event => {
                const field = message(event);
                if (!field || (current !== null && current !== 'typing')) return;
                // A keyboard can report the sent text once more, after "cancel".
                if (this.sending && field.value === submitted) return;
                if (!field.value.trim()) return set(null);
                set('typing');
                idle = window.setTimeout(() => set(null), IDLE_MS);
            });
            listen('focusout', event => {
                if (message(event) && current === 'typing') set(null);
            });
            // Leaving the app keeps the focus, and pauses the idle timer on phones.
            stops.on(document, 'visibilitychange', () => {
                if (document.hidden && current === 'typing') set(null);
            });
            listen('change', event => {
                if (event.target instanceof HTMLInputElement && event.target.type === 'file') chosen(event.target.files);
            });
            listen<CustomEvent<{ files: File[] }>>('wc-drop', event => chosen(event.detail.files));
        },

        /** Runs again whenever the recorder, an upload or sending changes. */
        report() {
            if (!hub) return;
            const stage = this.stage;
            const kind = this.kind;
            const field = this.transfer?.field;
            const sending = this.sending;
            submitted = sending
                ? this.$el.closest('[data-wc-composer]')?.querySelector<HTMLTextAreaElement>('textarea[name=message]')?.value
                : undefined;

            if (stage === 'recording' && kind) keep(kind);
            else if (field) keep(field === 'files' ? 'file' : media);
            else if (sending || current !== 'typing') {
                if (current !== null) set(null);
            }
        },

        destroy() {
            set(null);
            stops.dispose();
            hub = undefined;
        },
    });
}
