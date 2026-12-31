import { component, type Id, type Stop } from './alpine';
import { releaseIdleChannels } from './channels';
import { disposer } from './disposer';

export interface LiveConfig {
    channels: { name: string; event: string }[];
    scopes: string[];
    conversation: string | null;
    throttle: number;
    holdWhileTyping: boolean;
    reconnect: boolean;
}

interface Change {
    changed?: string[];
    conversation_id?: Id;
}

/** The socket library's channel, which tells each time it is joined. */
interface Subscription {
    bind(event: string, callback: () => void): unknown;
    unbind(event: string, callback: () => void): unknown;
}

/**
 * Calls `sync` with what live events named as changed, at most once per throttle period. What
 * arrives while the page is hidden, or while its field is being typed in, is kept until then.
 * Returns the way to stop, and nothing without Echo: the page then behaves as it does without
 * broadcasting.
 */
export function followLive(root: HTMLElement, config: LiveConfig, sync: (scopes: string[]) => unknown): Stop | undefined {
    if (!window.Echo) return;

    const stops = disposer();
    const pending = new Set<string>();
    let following = true;
    let timer: number | undefined;
    let lastRun = 0;

    const isTyping = () => {
        const field = document.activeElement;

        return Boolean(config.holdWhileTyping && field && root.contains(field)
            && field.matches('textarea, [contenteditable], input:not([type=checkbox]):not([type=radio]):not([type=file])'));
    };

    const run = () => {
        // Kept until the tab is visible again or the field is left.
        if (!following || !root.isConnected || document.hidden || isTyping()) return;

        const scopes = [...pending];
        pending.clear();
        lastRun = Date.now();
        // A call that failed is owed: it goes with the next signal, not in a loop of its own.
        Promise.resolve(sync(scopes)).catch(() => {
            if (following) scopes.forEach((scope) => pending.add(scope));
        });
    };

    // At most one call per throttle period; what arrives meanwhile goes into the next.
    const schedule = (delay: number) => {
        if (!following || timer !== undefined || pending.size === 0) return;

        const wait = Math.max(delay, lastRun + config.throttle - Date.now());

        timer = window.setTimeout(() => {
            timer = undefined;
            run();
        }, wait);
    };

    // Something was held back; give focus and other listeners a moment first.
    const resume = () => schedule(250);

    for (const { name, event } of config.channels) {
        const channel = window.Echo.private(name);
        const listener = (payload: Change) => {
            if (!Array.isArray(payload?.changed)) return;
            if (config.conversation !== null && String(payload.conversation_id) !== config.conversation) return;

            payload.changed
                .filter((scope) => config.scopes.includes(scope))
                .forEach((scope) => pending.add(scope));

            schedule(0);
        };

        channel.listen(event, listener);
        // Other components share the channel: remove this listener only.
        stops.add(() => channel.stopListening(event, listener));
    }

    stops.on(document, 'visibilitychange', resume);

    if (config.holdWhileTyping) {
        stops.on(root, 'focusout', resume);
    }

    // Events sent before a channel was joined, or while the connection was down, are lost.
    // A component whose root asks for changes reads them that way; an earlier published
    // view of it has no address to ask, and reads them here.
    if (config.reconnect !== false || root.dataset?.wcChanges === undefined) {
        const joined = () => {
            config.scopes.forEach((scope) => pending.add(scope));
            resume();
        };

        for (const { name } of config.channels) {
            const channel = (window.Echo.private(name) as unknown as { subscription?: Subscription }).subscription;

            channel?.bind('pusher:subscription_succeeded', joined);
            stops.add(() => channel?.unbind('pusher:subscription_succeeded', joined));
        }
    }

    return () => {
        following = false;
        clearTimeout(timer);
        timer = undefined;
        pending.clear();
        stops.dispose();
        releaseIdleChannels();
    };
}

interface LiveWire {
    $el: HTMLElement;
    syncLiveState(scopes: string[]): Promise<void>;
}

export function wirechatLive(config: LiveConfig) {
    let stop: Stop | undefined;

    return component<LiveWire>()({
        init() {
            stop ??= followLive(this.$wire.$el, config, (scopes) => this.$wire.syncLiveState(scopes));
        },

        destroy() {
            stop?.();
            stop = undefined;
        },
    });
}
