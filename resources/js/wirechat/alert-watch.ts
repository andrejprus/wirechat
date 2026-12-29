// The sound of a new message on a page that no live event tells of it. While nobody
// looks at the page it asks the server every few seconds; the answer holds no content.
import { prepareAlertSound, ring } from './alerts';
import { component, type Stop } from './alpine';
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
    message?: { id: number; age: number; hidden: boolean } | null;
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

const focused = () => document.visibilityState === 'visible' && document.hasFocus();

function watch({ url, channel, clock, live }: Settings): Stop | undefined {
    // The Android app's web view: the app itself notifies.
    if (/; wv\)/.test(navigator.userAgent)) return;

    const stops = disposer();
    const present = 'wirechat-focused:' + channel;
    const askedKey = 'wirechat-alerts-asked:' + channel;
    const others = typeof BroadcastChannel === 'function' ? new BroadcastChannel('wirechat-alerts:' + channel) : undefined;
    /** Since when nobody looks at this tab; never, while somebody does. */
    let awaySince = focused() ? Infinity : Date.now();
    let lively = Date.now();
    let highest = 0;
    let failures = 0;
    let joined = false;
    /** When this tab last asked. */
    let asked = 0;
    let asking: AbortController | undefined;
    let release: (() => void) | undefined;
    let stopped = false;

    // The focused tab holds a lock that the others see: none of them rings while the person is here.
    const look = () => {
        const here = focused();
        if (here) awaySince = Infinity;
        else if (awaySince === Infinity) awaySince = lively = Date.now();

        if (here && !release && navigator.locks) {
            const held = new Promise<void>((resolve) => { release = resolve; });
            void navigator.locks.request(present, { mode: 'shared' }, () => held).catch(() => {});
        } else if (!here && release) {
            release();
            release = undefined;
        }
    };

    const stop = () => {
        if (stopped) return;
        stopped = true;
        asking?.abort();
        release?.();
        others?.close();
        stops.dispose();
    };

    const hear = async ({ channel: of, message }: Answer) => {
        if (stopped || of !== channel || !message || message.id <= highest) return;
        highest = message.id;
        lively = Date.now();
        // It came while somebody was looking.
        if (Date.now() - message.age < awaySince - slack) return;
        // A phone shows and sounds nothing of a hidden notification, as with a live event.
        if (message.hidden && window.matchMedia?.('(pointer: coarse)').matches) return;
        const locks = await navigator.locks?.query().catch(() => undefined);
        if (stopped || locks?.held?.some(lock => lock.name === present)) return;

        await ring(channel + ':' + message.id);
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
            // Signed out, or no longer let in.
            if ([401, 403, 419].includes(response.status)) return stop();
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

    // One question serves every tab: the first tab that is due asks and passes the answer on.
    const tick = () => {
        look();
        if (stopped || asking || joined || focused()) return;

        const usual = Date.now() - lively < 600_000 ? often : calm;
        const pause = Math.min(usual * 2 ** failures, slowest);
        let last = asked;
        try {
            last = Math.max(last, Number(localStorage.getItem(askedKey)));
        } catch {
            // No storage: each tab keeps its own time.
        }
        // A clock that was set back does not stop the questions.
        if (Date.now() >= last && Date.now() - last < pause) return;

        asked = Date.now();
        try {
            localStorage.setItem(askedKey, String(asked));
        } catch {
            // As above.
        }
        void ask();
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
    stops.on(window, 'focus', look);
    stops.on(window, 'blur', look);
    stops.on(document, 'visibilitychange', look);
    stops.on(document, 'livewire:navigating', stop);
    if (live) {
        stops.add(watchConnection([channel], {
            joined(again) {
                joined = true;
                // What came while the connection was down is announced by no event.
                if (again && !asking && !focused()) void ask();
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
