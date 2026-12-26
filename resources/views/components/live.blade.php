{{-- Listens for changes made by others and asks the component around it to render again. --}}
@props(['config' => null])

@if ($config)
@assets
<script>
    window.wirechatLive ??= function (config) {
        const settle = 250;

        return {
            pending: new Set(),
            timer: null,
            lastRun: 0,
            stops: [],

            init() {
                // Without Echo the page behaves as it does without broadcasting.
                if (!window.Echo) return;

                for (const { name, event } of config.channels) {
                    const channel = window.Echo.private(name);
                    const listener = (payload) => this.changed(payload);

                    channel.listen(event, listener);
                    // Other components share the channel: remove this listener only, never leave.
                    this.stops.push(() => channel.stopListening(event, listener));
                }

                this.listen(document, 'visibilitychange', () => this.resume());

                if (config.holdWhileTyping) {
                    this.listen(this.$wire.$el, 'focusout', () => this.resume());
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
                    this.stops.push(() => connection.unbind('connected', connected));
                }
            },

            listen(target, type, listener) {
                target.addEventListener(type, listener);
                this.stops.push(() => target.removeEventListener(type, listener));
            },

            changed(payload) {
                if (!Array.isArray(payload?.changed)) return;
                if (config.conversation !== null && String(payload.conversation_id) !== config.conversation) return;

                payload.changed
                    .filter((scope) => config.scopes.includes(scope))
                    .forEach((scope) => this.pending.add(scope));

                this.schedule(0);
            },

            // Something was held back; give focus and other listeners a moment first.
            resume() {
                this.schedule(settle);
            },

            // At most one call per throttle period; what arrives meanwhile goes into the next.
            schedule(delay) {
                if (this.timer !== null || this.pending.size === 0) return;

                const wait = Math.max(delay, this.lastRun + config.throttle - Date.now());

                this.timer = setTimeout(() => {
                    this.timer = null;
                    this.run();
                }, wait);
            },

            run() {
                // Kept until the tab is visible again or the field is left.
                if (document.hidden || this.isTyping()) return;

                const scopes = [...this.pending];
                this.pending.clear();
                this.lastRun = Date.now();
                this.$wire.syncLiveState(scopes);
            },

            isTyping() {
                const field = document.activeElement;

                return Boolean(config.holdWhileTyping && field && this.$wire.$el.contains(field)
                    && field.matches('textarea, [contenteditable], input:not([type=checkbox]):not([type=radio]):not([type=file])'));
            },

            destroy() {
                clearTimeout(this.timer);
                this.stops.forEach((stop) => stop());
                this.stops = [];
            },
        };
    };
</script>
@endassets

<span x-data="wirechatLive(@js($config))" wire:key="wirechat-live-{{ $config['conversation'] }}-{{ md5(implode(',', $config['scopes'])) }}" data-wirechat-live
    {{ $attributes->class('pointer-events-none absolute end-2 top-2 z-10 block') }}>
    <span wire:loading.delay wire:target="syncLiveState" role="status">
        <x-wirechat::loading-spin class="!size-4" />
    </span>
</span>
@endif
