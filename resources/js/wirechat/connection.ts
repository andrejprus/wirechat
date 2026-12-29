// Whether the live connection brings a component its news: the socket is up and
// every private channel the component hears from is joined.
import type { Stop } from './alpine';
import { disposer } from './disposer';

/** Waits before a channel that is not joined is asked for again; the last one repeats. */
const retries = [5_000, 15_000, 30_000, 60_000, 300_000];

/** The socket library's channel. It does not ask again by itself after a refusal. */
interface Subscription {
    subscribed: boolean;
    subscriptionPending?: boolean;
    subscribe?(): void;
    bind(event: string, callback: () => void): unknown;
    unbind(event: string, callback: () => void): unknown;
}

export interface LiveState {
    /** All are joined; `again` when they were before, so something may have been missed. */
    joined(again: boolean): void;
    /** One is not. `refused` when it was turned down, else the socket is down for now. */
    lost(refused: boolean): void;
}

/** Without Echo or channels nothing is heard, and `state` is never called. */
export function watchConnection(names: string[], state: LiveState): Stop {
    const echo = window.Echo;
    const connection = echo?.connector?.pusher?.connection;
    const stops = disposer();
    if (!echo || !connection || !names.length) return stops.dispose;

    const channels = names.map(name => (echo.private(name) as unknown as { subscription?: Subscription }).subscription);
    let joined = false;
    let before = false;
    let tried = 0;
    let timer: number | undefined;

    const up = () => connection.state === 'connected';
    const all = () => up() && channels.every(channel => channel?.subscribed);

    const retry = () => {
        if (timer !== undefined || !up()) return;
        timer = window.setTimeout(() => {
            timer = undefined;
            if (!up() || all()) return;
            for (const channel of channels) {
                // A first join can still be on its way; one that stays so long was turned down by the server.
                if (channel && !channel.subscribed && (!channel.subscriptionPending || tried > 0)) channel.subscribe?.();
            }
            tried++;
            retry();
        }, retries[Math.min(tried, retries.length - 1)]);
    };

    const check = (refused = false) => {
        if (all()) {
            clearTimeout(timer);
            timer = undefined;
            tried = 0;
            if (joined) return;
            joined = true;
            state.joined(before);
            before = true;
            return;
        }
        if (joined || refused) state.lost(refused);
        joined = false;
        retry();
    };

    const changed = () => check();
    const failed = () => check(true);
    connection.bind('state_change', changed);
    stops.add(() => connection.unbind('state_change', changed));
    for (const channel of channels) {
        // Names with the library's own prefix: releaseIdleChannels() counts no listener of these.
        channel?.bind('pusher:subscription_succeeded', changed);
        channel?.bind('pusher:subscription_error', failed);
        stops.add(() => {
            channel?.unbind('pusher:subscription_succeeded', changed);
            channel?.unbind('pusher:subscription_error', failed);
        });
    }
    stops.add(() => clearTimeout(timer));
    check();

    return stops.dispose;
}
