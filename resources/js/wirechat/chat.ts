import { releaseIdleChannels } from './channels';
import { watchChanges } from './changes';
import { component, type Id } from './alpine';
import { disposer } from './disposer';
import { panelAccess, type AccessWire } from './access';
import { takeJump } from './search';
import { loadEmojiPicker } from './emoji';

interface Chat extends AccessWire {
    widget: boolean;
    dispatch(name: string, detail?: object): void;
    resyncConversation(): Promise<void>;
    jumpToMessage(id: number): Promise<void>;
}

/** How often an open chat asks for news while no live connection tells it. */
const checkEvery = 4000;

// Earlier published views pass a picker URL instead of a feature flag.
export function wirechatChat(conversationId: Id, broadcasting: boolean, picker: boolean | string | null) {
    const realtime = disposer();
    let stopChecking: (() => void) | undefined;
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
            // What was missed is read as after a reconnect.
            stopChecking?.();
            stopChecking = watchChanges(this.$el, { every: checkEvery, chat: true, changed: () => this.$wire.resyncConversation() });
            // Earlier published views give no address: they read again after a reconnect.
            if (!stopChecking && broadcasting) this.startRealtimeSync();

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
                    // Views that pass a URL mount the picker themselves. The composer loads it on first use.
                    if (typeof picker === 'string') void loadEmojiPicker().catch(() => {});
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
            stopChecking?.();
            realtime.dispose();
            // Livewire stops this chat's listeners without leaving its channel.
            releaseIdleChannels();
        },
    });
}
