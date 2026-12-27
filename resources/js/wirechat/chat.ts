import { component, type Id } from './alpine';
import { disposer } from './disposer';
import { panelAccess, type AccessWire } from './access';
import { takeJump } from './search';

interface Chat extends AccessWire {
    widget: boolean;
    dispatch(name: string, detail?: object): void;
    resyncConversation(): Promise<void>;
    jumpToMessage(id: number): Promise<void>;
}

// Earlier published views pass a picker URL instead of a feature flag.
export function wirechatChat(conversationId: Id, broadcasting: boolean, picker: boolean | string | null) {
    const realtime = disposer();
    let initialTimer: number;
    let initialFrame: number;

    return component<Chat>()({
        ...panelAccess(),
        initializing: true,
        conversationId,

        get isWidget(): boolean {
            return this.$wire.widget;
        },

        init() {
            if (broadcasting) this.startRealtimeSync();

            // Chat may mount after page load, including during wire:navigate.
            navigator.serviceWorker?.controller?.postMessage({
                type: 'REGISTER_CHAT',
                tag: this.$wire.panel + '-wirechat-tab',
            });

            initialTimer = setTimeout(() => {
                initialFrame = requestAnimationFrame(() => {
                    if (!this.$el.isConnected) return;
                    this.initializing = false;
                    this.$wire.dispatch('focus-input-field');
                    // Vite includes the module in this file. Register only for enabled
                    // panels, and let an element supplied by a host take precedence.
                    if (picker && !customElements.get('emoji-picker')) void import('emoji-picker-element');
                    this.$wire.dispatch('chat-opened', { conversation: conversationId });
                    const jump = takeJump(conversationId);
                    if (jump) void this.$wire.jumpToMessage(jump);
                });
            }, 120);
        },

        // Search and the info panel ask for a message of this chat.
        jumpHere(event: CustomEvent<{ conversation: Id; id: number }>) {
            if (String(event.detail.conversation) !== String(conversationId)) return;
            event.preventDefault();
            void this.$wire.jumpToMessage(event.detail.id);
        },

        startRealtimeSync() {
            realtime.dispose();
            const connector = window.Echo?.connector;
            const connection = connector?.pusher?.connection;
            let timer: number | undefined;

            const schedule = () => {
                clearTimeout(timer);
                if (document.visibilityState !== 'visible') return;

                timer = setTimeout(() => {
                    if (document.visibilityState === 'visible' && this.$el.isConnected) this.$wire.resyncConversation();
                }, 250);
            };

            if (typeof connector?.onConnectionChange === 'function') {
                realtime.add(connector.onConnectionChange(status => {
                    if (status === 'connected') schedule();
                }));
            } else if (connection) {
                connection.bind('connected', schedule);
                realtime.add(() => connection.unbind('connected', schedule));
            }

            realtime.on(window, 'online', schedule);
            realtime.on(document, 'visibilitychange', schedule);
            realtime.add(() => clearTimeout(timer));
        },

        destroy() {
            clearTimeout(initialTimer);
            cancelAnimationFrame(initialFrame);
            realtime.dispose();
        },
    });
}
