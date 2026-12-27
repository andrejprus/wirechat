import type { Id } from './alpine';
import { timeZone } from './locale';

export type Params = Record<string, Id | null | undefined>;

/** A JSON read in the reader's time zone. Empty parameters are left out. */
export async function ask<T>(url: string, params: Params, signal: AbortSignal): Promise<T> {
    const query = new URLSearchParams({ timezone: timeZone() });
    for (const [key, value] of Object.entries(params)) {
        if (value !== null && value !== undefined && value !== '') query.set(key, String(value));
    }

    return getJson<T>(`${url}?${query}`, signal);
}

export async function getJson<T>(url: string | URL, signal?: AbortSignal): Promise<T> {
    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
        ...(signal && { signal }),
    });
    if (!response.ok) throw new Error(String(response.status));

    return await response.json() as T;
}

/** The newest request wins; an older answer is dropped. */
export function latest() {
    let active: AbortController | undefined;

    return {
        next() {
            active?.abort();
            active = new AbortController();

            return active.signal;
        },
        stop() {
            active?.abort();
        },
    };
}
