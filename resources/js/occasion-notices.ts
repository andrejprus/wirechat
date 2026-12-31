// The browser notification of a reminder, for the card of either stack. No Vue and no Alpine here:
// app.js and the application's Vue screens both import it.
import { announce, watching } from './wirechat/alerts';

export interface Notice {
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

/** Asks for what should be announced and announces it. `claim` hands each occasion out once. */
export async function notify(claim: () => Promise<Notice[]>) {
    // Nothing is claimed by a page that could not show it.
    if (window.Notification?.permission !== 'granted' || /; wv\)/.test(navigator.userAgent)) return;

    for (const notice of await claim()) {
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
