// The sound of a new message on a page that no live event tells of it. One tab of a
// browser asks the server every few seconds; the answer holds no content.
import { claim, prepareAlertSound, ring, watching } from './alerts';
import { component, type Id, type Stop } from './alpine';
import { watchConnection } from './connection';
import { disposer } from './disposer';

interface Settings {
    url: string;
    /** The viewer's own channel: names the account that the page belongs to. */
    channel: string;
    /** The script that ticks in a worker. */
    clock: string;
    /** Live events announce messages while the channel is joined. */
    live: boolean;
}

interface Answer {
    channel?: unknown;
    message?: { id: number; conversation: Id; age: number; hidden: boolean } | null;
}

/** Between two questions of a browser, and after ten minutes without a message. */
const often = 10_000;
const calm = 20_000;
/** The longest pause after answers that failed. */
const slowest = 60_000;
/** A request that gets no answer is given up. */
const patience = 15_000;
/** The age of a message is told in the server's seconds. */
const slack = 1_500;
/** A focused tab says so every two seconds; older than this, nobody is there. */
const present = 5_000;
/** News of the page itself asks at once, but not sooner than this after the last question. */
const soonest = 2_000;

const focused = () => document.visibilityState === 'visible' && document.hasFocus();
/** Whether `since` is less than `pause` ago; a clock that was set back counts as long ago. */
const within = (since: number, pause: number) => Date.now() >= since && Date.now() - since < pause;
/** What arrived before the page was opened is history, also after wire:navigate. */
const opened = Date.now();
/** Since when somebody looks at this page; never, while nobody does. */
let lookingSince = Infinity;
/** What came before this had been asked for by the time the current look began. */
let awayFrom = opened;

// What the tabs of a browser tell each other. Without storage each knows only itself.
function stored(key: string): number {
    try {
        return Number(localStorage.getItem(key)) || 0;
    } catch {
        return 0;
    }
}

function keep(key: string, time: number) {
    try {
        localStorage.setItem(key, String(time));
    } catch {
        // As above.
    }
}

function watch({ url, channel, clock, live }: Settings): Stop | undefined {
    // The Android app's web view: the app itself notifies.
    if (/; wv\)/.test(navigator.userAgent)) return;

    const stops = disposer();
    /** When somebody last looked at any tab of this account. */
    const seenKey = 'wirechat-alerts-seen:' + channel;
    const askedKey = 'wirechat-alerts-asked:' + channel;
    const others = typeof BroadcastChannel === 'function' ? new BroadcastChannel('wirechat-alerts:' + channel) : undefined;
    let lively = Date.now();
    let highest = 0;
    let failures = 0;
    let joined = false;
    /** When this tab last asked. */
    let asked = 0;
    let asking: AbortController | undefined;
    let stopped = false;

    /** Once nobody is there: what came since the last question before the last look ended. */
    const unasked = () => Math.max(opened, stored(seenKey) - calm);

    // The focused tab notes that somebody is here, and once more as they leave.
    const look = () => {
        if (focused()) {
            if (lookingSince === Infinity) {
                // Read before this look is noted over the end of the last one.
                awayFrom = unasked();
                lookingSince = lively = Date.now();
            }
            keep(seenKey, Date.now());
        } else if (lookingSince !== Infinity) {
            lookingSince = Infinity;
            lively = Date.now();
            keep(seenKey, lively);
        }
    };
    /** While somebody is at another tab, that one asks and decides for all. */
    const elsewhere = () => !focused() && within(stored(seenKey), present);

    const stop = () => {
        if (stopped) return;
        stopped = true;
        asking?.abort();
        others?.close();
        stops.dispose();
    };

    const hear = async ({ channel: of, message }: Answer) => {
        if (stopped || of !== channel || !message || message.id <= highest) return;
        look();
        if (elsewhere()) return;
        highest = message.id;
        lively = Date.now();
        // Tells who wrote that it is here, also from a hidden page (presence.ts).
        window.dispatchEvent(new CustomEvent<number>('wirechat-arrived', { detail: message.id }));
        // By this browser's clock. What came while nobody was there is told also on return,
        // where no tab has told it yet.
        const arrived = Date.now() - message.age;
        if (arrived < (focused() ? awayFrom : unasked()) - slack) return;
        // A phone shows and sounds nothing of a hidden notification, as with a live event.
        if (message.hidden && window.matchMedia?.('(pointer: coarse)').matches) return;

        const entry = channel + ':' + message.id;
        // It came with that chat in front of the reader: no tab sounds it, now or later.
        if (arrived >= lookingSince - slack && watching(message.conversation)) await claim(entry);
        else await ring(entry);
    };

    const ask = async () => {
        const request = asking = new AbortController();
        const given = window.setTimeout(() => request.abort(), patience);
        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: request.signal,
            });
            // Signed out. A refusal for other reasons may pass, and is asked again, ever later.
            if ([401, 419].includes(response.status)) return stop();
            if (!response.ok) throw new Error();

            const answer = await response.json() as Answer;
            // Another account signed in to this browser.
            if (answer.channel !== channel) return stop();
            failures = 0;
            others?.postMessage(answer);
            await hear(answer);
        } catch {
            failures++;
        } finally {
            clearTimeout(given);
            if (asking === request) asking = undefined;
        }
    };

    const askNow = () => {
        asked = Date.now();
        keep(askedKey, asked);
        void ask();
    };

    // One question serves every tab: the first tab that is due asks and passes the answer on.
    const tick = () => {
        look();
        if (stopped || asking || joined || elsewhere()) return;

        const usual = Date.now() - lively < 600_000 ? often : calm;
        if (within(Math.max(asked, stored(askedKey)), Math.min(usual * 2 ** failures, slowest))) return;
        askNow();
    };

    // Asks at once when somebody returns, and when the page read something new by itself
    // (changes.ts): what it now shows is heard with it.
    const news = () => {
        look();
        if (!stopped && !asking && !joined && !elsewhere() && !within(Math.max(asked, stored(askedKey)), soonest)) askNow();
    };

    const startClock = () => {
        let timer: number | undefined;
        const fall = () => { if (!stopped) timer ??= window.setInterval(tick, 2000); };
        stops.add(() => clearInterval(timer));
        try {
            const worker = new Worker(clock);
            worker.onmessage = tick;
            worker.onerror = fall;
            stops.add(() => worker.terminate());
        } catch {
            // Assets on another origin: the page's own timer, which a hidden page slows down.
            fall();
        }
    };

    prepareAlertSound();
    if (others) others.onmessage = ({ data }: MessageEvent<Answer>) => void hear(data);
    stops.on(window, 'focus', news);
    stops.on(window, 'blur', look);
    stops.on(document, 'visibilitychange', look);
    stops.on(window, 'wirechat-news', news);
    stops.on(document, 'livewire:navigating', stop);
    if (live) {
        stops.add(watchConnection([channel], {
            joined(again) {
                joined = true;
                // What came while the connection was down is announced by no event.
                if (again && !asking && !elsewhere()) askNow();
            },
            lost() {
                joined = false;
            },
        }));
    }
    look();
    startClock();

    return stop;
}

export function wirechatAlertWatch(settings: Settings) {
    let stop: Stop | undefined;

    return component()({
        init() {
            stop = watch(settings);
        },
        destroy() {
            stop?.();
        },
    });
}
