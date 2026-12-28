import { announce, openChat, prepareAlertSound, registerTab, watching, type ChatTarget } from './alerts';
import { component, type Id, type Stop } from './alpine';

interface Settings {
    channel: string;
    panelId: string;
    serviceWorkerPath: string;
    user: string;
    group: string;
    privateTitle: string;
    privateBody: string;
    newMessages: string;
    groupBody: string;
    voiceMessage: string;
    videoMessage: string;
}

interface ParticipantEvent {
    is_request?: boolean;
    redirect_url?: string | null;
    notification?: {
        enabled?: boolean;
        show_preview?: boolean;
        sound?: boolean;
        conversation_name?: string | null;
        conversation_avatar_url?: string | null;
        content?: 'name_text' | 'name' | 'count' | 'generic' | 'hidden';
        count?: number | null;
    };
    message?: {
        id: Id;
        body?: string | null;
        attachment?: { recording?: 'voice' | 'video_message' };
        conversation_id: Id;
        sendable?: { wirechat_name?: string | null; wirechat_avatar_url?: string | null };
        conversation?: { type: string; group?: { name?: string | null; cover_url?: string | null } | null };
    };
}

type Receiver = (event: ParticipantEvent) => void;
const subscriptions = new Map<string, { owners: Set<Receiver>; stop: Stop }>();
const eventName = '.Wirechat\\Wirechat\\Events\\NotifyParticipant';

// Browser permission belongs to this origin, independently of saved account preferences.
export function wirechatNotificationPermission() {
    return component()({
        available: false,
        /** Denied: only the browser's own settings can allow it again. */
        blocked: false,
        /** iPhone and iPad offer notifications to installed web apps only. */
        install: false,
        pending: false,
        init() { this.refresh(); },
        refresh() {
            if (this.pending) return;
            this.available = Boolean(window.isSecureContext && window.Echo?.private
                && window.Notification?.permission === 'default'
                && typeof Notification.requestPermission === 'function');
            this.blocked = window.Notification?.permission === 'denied';
            const { userAgent = '', maxTouchPoints = 0 } = window.navigator ?? {};
            this.install = !window.Notification
                && (/iP(hone|ad|od)/.test(userAgent) || (/Macintosh/.test(userAgent) && maxTouchPoints > 1));
        },
        async request() {
            this.refresh();
            if (!this.available || this.pending) return;

            // The footer around the button, which leaves the page once there is nothing to ask.
            const footer = this.$root;
            this.pending = true;
            try {
                await Notification.requestPermission();
            } catch {
                console.warn('Wirechat notification permission unavailable');
            } finally {
                this.pending = false;
                this.refresh();
                if (!this.available && footer?.isConnected && footer.contains(document.activeElement)) {
                    footer.closest('.wc-settings-page')?.querySelector<HTMLElement>('[data-wc-setting="enabled"] button')?.focus();
                }
            }
        },
    });
}

export function wirechatNotifications(settings: Settings) {
    const { channel: key, panelId, serviceWorkerPath } = settings;
    const tab = panelId + '-wirechat-tab';
    let unsubscribe: Stop | undefined;
    let disposed = false;

    function start() {
        if (disposed || unsubscribe || !window.Echo?.private) return;

        let subscription = subscriptions.get(key);
        if (!subscription) {
            const channel = window.Echo.private(key);
            const owners = new Set<Receiver>();
            // Dispatch once, through the first owner that is still mounted.
            const deliver = (event?: ParticipantEvent | null) => {
                if (!event || typeof event !== 'object' || Array.isArray(event)) return;
                return owners.values().next().value?.(event);
            };
            channel.listen(eventName, deliver);
            subscription = { owners, stop: () => channel.stopListening(eventName, deliver) };
            subscriptions.set(key, subscription);

            navigator.serviceWorker?.register(serviceWorkerPath, { updateViaCache: 'none' })
                .catch(() => console.warn('Wirechat Service Worker registration failed'));
        }

        const { owners, stop } = subscription;
        owners.add(receive);
        unsubscribe = () => {
            owners.delete(receive);
            if (owners.size) return;
            subscriptions.delete(key);
            stop();
        };
    }

    // A clicked notification asks this tab to show its chat.
    function clicked({ data }: MessageEvent<(ChatTarget & { type?: string }) | null>) {
        if (data?.type === 'WIRECHAT_OPEN_CHAT' && data.tab === tab) openChat(data);
    }

    function stop() {
        disposed = true;
        navigator.serviceWorker?.removeEventListener?.('message', clicked);
        document.removeEventListener('DOMContentLoaded', start);
        document.removeEventListener('livewire:navigating', stop);
        unsubscribe?.();
        unsubscribe = undefined;
    }

    function receive(event: ParticipantEvent) {
        if (disposed) return;
        window.Livewire?.dispatch(event.is_request ? 'refresh-requests' : 'refresh-chats');

        const { message, redirect_url: url, notification } = event;
        // Requests wait quietly; muted chats and switched-off notifications arrive as disabled.
        if (!url || event.is_request || notification?.enabled === false || !message?.conversation) return;

        const content = notification?.content;
        // A browser cannot tell whether the screen is locked, so a phone shows nothing.
        if (content === 'hidden' && window.matchMedia?.('(pointer: coarse)').matches) return;
        const anonymous = content === 'count' || content === 'generic' || content === 'hidden';

        const sender = message.sendable?.wirechat_name || settings.user;
        const preview = notification?.show_preview !== false;
        // Anonymous notifications replace each other, so they do not even show how many chats wrote.
        const tag = 'wirechat-notification-' + key + (anonymous ? '' : '-' + message.conversation_id);
        const group = message.conversation.group;
        let title = preview ? sender : settings.privateTitle;
        const recording = message.attachment?.recording;
        const text = message.body || (recording === 'voice' ? settings.voiceMessage
            : recording === 'video_message' ? settings.videoMessage : '');
        let body = preview ? text : settings.privateBody.replace(':sender', () => sender);
        let icon = message.sendable?.wirechat_avatar_url;

        if (message.conversation.type === 'group') {
            title = notification?.conversation_name || group?.name || settings.group;
            body = preview ? sender + ': ' + text : settings.groupBody.replace(':sender', () => sender);
            icon = notification?.conversation_avatar_url || group?.cover_url;
        }

        if (anonymous) {
            title = content === 'count' ? settings.newMessages.replace(':count', String(notification?.count ?? 1)) : settings.privateTitle;
            body = '';
            icon = undefined;
        }

        // The returned promise settles once this tab has decided what to do.
        return announce({
            entry: key + ':' + message.id,
            watching: watching(message.conversation_id, url),
            sound: notification?.sound !== false,
            title,
            options: {
                body, tag, renotify: true,
                ...(icon ? { icon } : {}),
                data: { url, conversation: message.conversation_id, panel: panelId, tab },
            },
        });
    }

    return {
        init() {
            document.addEventListener('livewire:navigating', stop, { once: true });
            prepareAlertSound();
            registerTab(tab);
            navigator.serviceWorker?.addEventListener?.('message', clicked);
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
            else start();
        },
        destroy: stop,
    };
}
