// Livewire and the package stop their own listeners but never leave a channel:
// another consumer may share it. Without this, every chat ever opened stays
// subscribed. A channel is left once nothing listens to it any more.

interface Bound {
    subscription?: {
        callbacks?: { _callbacks?: Record<string, unknown> };
        global_callbacks?: unknown[];
    };
}

/** Participant channels are shared by the whole page; only chats come and go. */
const CONVERSATION = /^private-[^.]+\.conversation\.[^.]+$/;

let timer: number | undefined;

/** Whether only the socket library still listens. Unknown internals count as in use. */
function idle(channel: Bound) {
    const events = channel.subscription?.callbacks?._callbacks;

    return events !== undefined && !channel.subscription?.global_callbacks?.length
        && Object.keys(events).every((name) => name.startsWith('_pusher:'));
}

/** Call when a consumer goes away. It waits, so the others can let go and the next chat can listen. */
export function releaseIdleChannels(delay = 1000) {
    clearTimeout(timer);
    timer = setTimeout(() => {
        const echo = window.Echo;
        const channels = (echo?.connector as { channels?: Record<string, Bound> } | undefined)?.channels ?? {};

        for (const [name, channel] of Object.entries(channels)) {
            if (CONVERSATION.test(name) && idle(channel)) echo?.leaveChannel(name);
        }
    }, delay);
}
