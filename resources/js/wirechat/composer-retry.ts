// Sends a message again after its request got no answer. Kept in memory only:
// neither a reload nor another tab ever sends by itself.
import { disposer, type Disposer } from './disposer';
import { quietFailures } from './failures';
import { privateEvent } from './private-storage';

/**
 * Waits between attempts, for a connection that returns without the browser saying
 * so: about a quarter of an hour in all, then the send is given up.
 */
const delays = [5_000, 15_000, 30_000, 60_000, ...Array<number>(7).fill(120_000)];
/** After reconnecting the chat first reads what it missed. */
const reconnect = 1_000;
/** These change what a send carries, not always visibly. */
const changesDraft = new Set([
    'setReply', 'setQuotedReply', 'removeReply', '_startUpload', '_removeUpload', 'reorderUploads', 'applyPhotoEdit',
    'editMessage', 'editLastMessage', 'toggle',
]);

export interface RetryWire {
    $el: HTMLElement;
    __instance: { snapshot: { data: Record<string, unknown> } };
    media: unknown[];
    files: unknown[];
    sendAttempt: string | null;
    replyQuote?: unknown;
    mentionIds?: number[];
    canSendAgain(text: string, seconds: number): Promise<boolean>;
    $hook?(name: 'morphed', callback: () => void): (() => void) | undefined;
    $interceptAction?(callback: (hooks: { action: { name: string } }) => void): (() => void) | undefined;
    interceptMessage(name: 'canSendAgain', callback: (hooks: { onError(handler: () => void): void }) => void): () => void;
    interceptMessage(callback: (hooks: { message: object; onFinish(handler: () => void): void }) => void): () => void;
}

export type DraftEvents = Pick<RetryWire, '$hook' | '$interceptAction'>;

/** Both a new send and a network retry expire when their draft or its owner changes. */
export function watchDraft(wire: DraftEvents, stops: Disposer, cancel: () => void, check: () => void) {
    stops.on(window, privateEvent, cancel);
    stops.on(document, 'livewire:navigating', cancel);
    stops.add(wire.$hook?.('morphed', check));
    stops.add(wire.$interceptAction?.(({ action }) => { if (changesDraft.has(action.name)) cancel(); }));
}

interface Composer {
    /** Whether something else is being done with the composer. */
    busy(): boolean;
    send(): Promise<void>;
    waiting(value: boolean): void;
}

export function keepResending(input: HTMLTextAreaElement, wire: RetryWire, composer: Composer) {
    let armed: string | undefined;
    /** When what is armed was first sent: the server remembers a send for a while only. */
    let first: { mark: string; at: number } | undefined;
    let timer: ReturnType<typeof setTimeout> | undefined;
    let tried = 0;
    let running = false;
    let stopped = false;
    /** Requests of this chat that have not finished. */
    const pending = new Set<object>();

    /** Everything a send carries. The reply is a model, which only the snapshot names. */
    const mark = () => JSON.stringify([
        input.value, wire.media, wire.files, wire.mentionIds, wire.sendAttempt, wire.replyQuote, wire.__instance.snapshot.data.replyMessage,
    ]);
    const disarm = () => {
        clearTimeout(timer);
        armed = undefined;
        composer.waiting(false);
    };
    const check = () => { if (armed !== undefined && mark() !== armed) disarm(); };
    const later = (delay: number | undefined) => {
        clearTimeout(timer);
        if (delay !== undefined) timer = setTimeout(() => void attempt(), delay);
    };
    const backOff = () => {
        const delay = delays[tried++];
        // Nothing would ever send it: the notice must not go on saying so. Offline, 'online' still will.
        if (delay === undefined && window.navigator.onLine !== false) return disarm();
        later(delay);
    };

    async function attempt() {
        check();
        const expected = armed;
        // Offline for certain: the browser will say when that ends.
        if (expected === undefined || !first || running || window.navigator.onLine === false) return;
        if (!input.isConnected) return disarm();
        if (composer.busy()) return later(delays[0]);
        running = true;
        // The first failure was reported; repeating it would only pile up notices.
        quietFailures.add(wire.$el);
        try {
            let allowed: boolean;
            try {
                allowed = await wire.canSendAgain(input.value, Math.ceil((Date.now() - first.at) / 1000));
            } catch {
                // No answer yet. A refusal has disarmed already.
                if (armed === expected) backOff();
                return;
            }
            check();
            if (armed !== expected) return;
            if (!allowed) return disarm();
            // Behind another request this one would be built later, from a draft
            // that may have changed by then.
            if (composer.busy() || pending.size) return later(reconnect);
            await composer.send();
        } finally {
            running = false;
            quietFailures.delete(wire.$el);
        }
    }

    const stops = disposer();
    stops.on(input, 'input', check);
    stops.on(window, 'online', () => {
        if (armed === undefined) return;
        // The network is often not ready yet when the browser says so.
        tried = 0;
        later(reconnect);
    });
    watchDraft(wire, stops, disarm, check);
    stops.add(wire.interceptMessage('canSendAgain', ({ onError }) => onError(disarm)));
    stops.add(wire.interceptMessage(({ message, onFinish }) => {
        pending.add(message);
        onFinish(() => pending.delete(message));
    }));

    return {
        mark,
        disarm,
        /** A send of `sent` got no answer; `at` is when it started. */
        arm(sent: string, at: number, repeated: boolean) {
            if (stopped || mark() !== sent) return;
            if (first?.mark !== sent) first = { mark: sent, at };
            if (!repeated) tried = 0;
            armed = sent;
            composer.waiting(true);
            backOff();
        },
        stop() {
            stopped = true;
            disarm();
            stops.dispose();
        },
    };
}
