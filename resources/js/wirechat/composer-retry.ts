// Sends a message again after its request got no answer. Kept in memory only:
// neither a reload nor another tab ever sends by itself.
import { disposer } from './disposer';
import { quietFailures } from './failures';
import { privateEvent } from './private-storage';

/** Waits between attempts, for a connection that returns without the browser saying so. */
const delays = [5_000, 15_000, 30_000, 60_000, 120_000];
/** After reconnecting the chat first reads what it missed. */
const reconnect = 1_000;
/** These change what a send carries, not always visibly. */
const changes = new Set([
    'setReply', 'setQuotedReply', 'removeReply', '_startUpload', '_removeUpload', 'reorderUploads', 'applyPhotoEdit',
]);

export interface RetryWire {
    $el: HTMLElement;
    __instance: { snapshot: { data: Record<string, unknown> } };
    media: unknown[];
    files: unknown[];
    sendAttempt: string | null;
    replyQuote?: unknown;
    canSendAgain(text: string, seconds: number): Promise<boolean>;
    $hook?(name: 'morphed', callback: () => void): (() => void) | undefined;
    $interceptAction?(callback: (hooks: { action: { name: string } }) => void): (() => void) | undefined;
    interceptMessage(name: 'canSendAgain', callback: (hooks: { onError(handler: () => void): void }) => void): () => void;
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

    /** Everything a send carries. The reply is a model, which only the snapshot names. */
    const mark = () => JSON.stringify([
        input.value, wire.media, wire.files, wire.sendAttempt, wire.replyQuote, wire.__instance.snapshot.data.replyMessage,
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
    const backOff = () => later(delays[tried++]);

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
            if (composer.busy()) return later(delays[0]);
            await composer.send();
        } finally {
            running = false;
            quietFailures.delete(wire.$el);
        }
    }

    const stops = disposer();
    stops.on(input, 'input', check);
    stops.on(window, 'online', () => { if (armed !== undefined) later(reconnect); });
    stops.on(window, privateEvent, disarm);
    stops.on(document, 'livewire:navigating', disarm);
    stops.add(wire.$hook?.('morphed', check));
    stops.add(wire.$interceptAction?.(({ action }) => { if (changes.has(action.name)) disarm(); }));
    stops.add(wire.interceptMessage('canSendAgain', ({ onError }) => onError(disarm)));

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
