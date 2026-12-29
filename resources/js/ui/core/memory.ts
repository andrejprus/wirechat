/*
 * What screens have read, kept to open them again at once. It is private data: it stays in memory
 * only, apart for every panel and account, and goes with the sign-in that it belongs to.
 */

import { privateEvent } from '../../wirechat/private-storage';

/** Whose it is. */
interface Holder {
    panel: string;
    viewer: string;
}

const LIMIT = 20;

/** The one used longest ago stands first. */
const kept = new Map<string, unknown>();

const keyOf = ({ panel, viewer }: Holder, id: string) => JSON.stringify([panel, viewer, id]);

export function remember(holder: Holder, id: string, value: unknown) {
    const key = keyOf(holder, id);
    kept.delete(key);
    kept.set(key, value);
    if (kept.size > LIMIT) kept.delete(kept.keys().next().value!);
}

export function recall<Value>(holder: Holder, id: string): Value | undefined {
    const key = keyOf(holder, id);
    if (!kept.has(key)) return;
    const value = kept.get(key) as Value;
    remember(holder, id, value);

    return value;
}

export function forget(holder: Holder, id: string) {
    kept.delete(keyOf(holder, id));
}

export function purge() {
    kept.clear();
}

if (typeof window !== 'undefined') {
    // A lost access, a sign-out here or in another tab, and a page brought back from the browser's cache.
    window.addEventListener('wc-panel-denied', purge);
    window.addEventListener(privateEvent, purge);
    window.addEventListener('pageshow', event => {
        if (event.persisted) purge();
    });
}
