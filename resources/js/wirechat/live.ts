import { component, type Id } from './alpine';
import { releaseIdleChannels } from './channels';
import { disposer } from './disposer';

interface LiveConfig {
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

interface LiveWire {
    $el: HTMLElement;
    syncLiveState(scopes: string[]): Promise<void>;
}

export function wirechatLive(config: LiveConfig) {
    let mounted = false;
    const stops = disposer();

    return component<LiveWire>()({
        pending: new Set<string>(),
        timer: undefined as number | undefined,
        lastRun: 0,

        init() {
            // Without Echo the page behaves as it does without broadcasting.
            if (mounted || !window.Echo) return;
            mounted = true;

            for (const { name, event } of config.channels) {
                const channel = window.Echo.private(name);
                const listener = (payload: Change) => this.changed(payload);

                channel.listen(event, listener);
                // Other components share the channel: remove this listener only.
                stops.add(() => channel.stopListening(event, listener));
            }

            stops.on(document, 'visibilitychange', () => this.resume());

            if (config.holdWhileTyping) {
                stops.on(this.$wire.$el, 'focusout', () => this.resume());
            }

            // Events sent while the connection was down are lost.
            const connection = window.Echo.connector?.pusher?.connection;

            if (connection && config.reconnect !== false) {
                let hasConnected = connection.state === 'connected';
                const connected = () => {
                    if (hasConnected) {
                        config.scopes.forEach((scope) => this.pending.add(scope));
                        this.resume();
                    }

                    hasConnected = true;
                };

                connection.bind('connected', connected);
                stops.add(() => connection.unbind('connected', connected));
            }
        },

        changed(payload: Change) {
            if (!Array.isArray(payload?.changed)) return;
            if (config.conversation !== null && String(payload.conversation_id) !== config.conversation) return;

            payload.changed
                .filter((scope) => config.scopes.includes(scope))
                .forEach((scope) => this.pending.add(scope));

            this.schedule(0);
        },

        // Something was held back; give focus and other listeners a moment first.
        resume() {
            this.schedule(250);
        },

        // At most one call per throttle period; what arrives meanwhile goes into the next.
        schedule(delay: number) {
            if (!mounted || this.timer !== undefined || this.pending.size === 0) return;

            const wait = Math.max(delay, this.lastRun + config.throttle - Date.now());

            this.timer = setTimeout(() => {
                this.timer = undefined;
                this.run();
            }, wait);
        },

        run() {
            // Kept until the tab is visible again or the field is left.
            if (!mounted || !this.$wire.$el.isConnected || document.hidden || this.isTyping()) return;

            const scopes = [...this.pending];
            this.pending.clear();
            this.lastRun = Date.now();
            // A call that failed is owed: it goes with the next signal, not in a loop of its own.
            Promise.resolve(this.$wire.syncLiveState(scopes)).catch(() => {
                if (mounted) scopes.forEach((scope) => this.pending.add(scope));
            });
        },

        isTyping() {
            const field = document.activeElement;

            return Boolean(config.holdWhileTyping && field && this.$wire.$el.contains(field)
                && field.matches('textarea, [contenteditable], input:not([type=checkbox]):not([type=radio]):not([type=file])'));
        },

        destroy() {
            mounted = false;
            clearTimeout(this.timer);
            this.timer = undefined;
            this.pending.clear();
            stops.dispose();
            releaseIdleChannels();
        },
    });
}
