// The reminder card of birthdays and anniversaries, and its browser notification.
import { announce, openChat, watching } from './wirechat/alerts';
import { component, register } from './wirechat/alpine';

interface Notice {
    entry: string;
    conversation: number;
    url: string;
    panel: string;
    title: string;
    body: string;
    icon: string | null;
    content: string;
    sound: boolean;
}

interface Wire {
    claimNotifications: () => Promise<Notice[]>;
}

async function notify(wire: Wire) {
    // Nothing is claimed by a page that could not show it.
    if (window.Notification?.permission !== 'granted' || /; wv\)/.test(navigator.userAgent)) return;

    for (const notice of await wire.claimNotifications()) {
        // A browser cannot tell whether the screen is locked, so a phone shows nothing.
        if (notice.content === 'hidden' && window.matchMedia('(pointer: coarse)').matches) continue;

        await announce({
            entry: notice.entry,
            watching: watching(notice.conversation, notice.url),
            sound: notice.sound,
            title: notice.title,
            options: {
                body: notice.body,
                tag: notice.entry,
                ...(notice.icon ? { icon: notice.icon } : {}),
                data: { url: notice.url, conversation: notice.conversation, panel: notice.panel, tab: notice.panel + '-wirechat-tab' },
            },
        });
    }
}

/** `announces` is on for one card of the page: the one above the list. */
export function occasionReminders(announces: boolean) {
    let timer: number | undefined;

    return component<Wire>()({
        init() {
            if (!announces) return;
            const wire = this.$wire;
            const check = () => void notify(wire).catch(() => console.warn('Reminder notification unavailable'));
            check();
            timer = window.setInterval(check, 15 * 60_000);
        },
        destroy() {
            window.clearInterval(timer);
        },
        open() {
            const { url, conversation, panel } = this.$el.dataset;
            if (!url || !conversation || !panel) return;
            openChat({ url, conversation, panel, tab: panel + '-wirechat-tab' });
            // An opening chat focuses its field by itself; one already open is asked to.
            this.$dispatch('focus-input-field', {});
        },
    });
}

register({ occasionReminders });
