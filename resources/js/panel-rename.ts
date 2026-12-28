// The chat panel was renamed: what this browser keeps under the old panel id
// (unsent texts, playback positions, dismissed banners) moves to the new one.
const prefixes = ['wirechat-draft:', 'wirechat-resume:', 'wirechat.join-requests-banner.'];
const from = 'test';
const to = 'chats';

try {
    const storage = window.localStorage;
    for (const key of Object.keys(storage)) {
        const prefix = prefixes.find(start => key.startsWith(start + from) && [':', '.'].includes(key.charAt(start.length + from.length)));
        if (prefix === undefined) continue;
        const next = prefix + to + key.slice(prefix.length + from.length);
        if (storage.getItem(next) === null) storage.setItem(next, storage.getItem(key)!);
        storage.removeItem(key);
    }
    storage.removeItem(`wirechat:purged:${from}`);
} catch {
    // Storage can be refused or full: the old entries then simply stay.
}
