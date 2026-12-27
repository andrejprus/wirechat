// What this browser keeps about the chats of one signed-in account: unsent
// texts and playback positions. Keys are `<prefix><panel>:<viewer>:<id>`.
// Logging out removes them, and no page opened before that writes them back.

export const draftPrefix = 'wirechat-draft:';
export const resumePrefix = 'wirechat-resume:';
const prefixes = [draftPrefix, resumePrefix];
const purged = 'wirechat:purged:';

export const privateEvent = 'wirechat:purged';

function remove(matches: (rest: string) => boolean) {
    const storage = window.localStorage;
    const keys: string[] = [];
    for (let index = 0; index < storage.length; index++) {
        const key = storage.key(index);
        const prefix = key === null ? undefined : prefixes.find(start => key.startsWith(start));
        if (key !== null && prefix !== undefined && matches(key.slice(prefix.length))) keys.push(key);
    }
    for (const key of keys) storage.removeItem(key);
}

/** After a logout: everything of one panel, or of all panels without a name. */
export function purgePrivate(panel?: string) {
    try {
        window.localStorage.setItem(purged + (panel ?? '*'), String(Date.now()));
        remove(rest => panel === undefined || rest.startsWith(`${panel}:`));
    } catch {
        // Storage can be refused; then nothing was kept either.
        return;
    }
    window.dispatchEvent(new CustomEvent(privateEvent));
}

/** Somebody else is signed in on this device: what another account left goes. */
export function purgeOtherViewers(panel: string, viewer: string) {
    try {
        remove(rest => rest.startsWith(`${panel}:`) && !rest.startsWith(`${panel}:${viewer}:`));
    } catch {
        // As above.
    }
}

/** Whether a logout came after this moment, so its page must not write any more. */
export function purgedSince(key: string, moment: number) {
    try {
        const panel = key.slice(key.indexOf(':') + 1).split(':')[0];
        return [panel, '*'].some(name => Number(window.localStorage.getItem(purged + name) ?? 0) >= moment);
    } catch {
        return false;
    }
}
