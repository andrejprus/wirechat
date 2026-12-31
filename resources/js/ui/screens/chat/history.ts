/*
 * The window of messages that an open chat holds: it is read, stepped up and down and brought up to
 * date here, one request at a time. What was shown is kept in memory, to open the chat again at once
 * and then check it with the server.
 */

import { shallowRef } from 'vue';
import { UiError } from '../../core/errors';
import type { client } from '../../core/http';
import { forget, recall, remember } from '../../core/memory';
import type { Answer, Row, Shown, View } from './types';

export type Kind = 'open' | 'older' | 'newer' | 'sync' | 'jump' | 'latest' | 'unread';

/** Draws the change and puts the reader where they belong after a read of this kind. */
export type Place = (change: () => void, kind: Kind, anchor: number | null) => Promise<void>;

/** A chat remembered longer ago than this is read anew. */
const FRESH_FOR = 900_000;

interface Kept {
    view: View;
    unread: string;
    at: number;
}

interface Options {
    api: ReturnType<typeof client>;
    holder: { panel: string; viewer: string };
    conversation: string;
    place: Place;
    /** Whether the reader is at the end, so that new messages move them on. */
    atEnd: () => boolean;
    /** A refusal of a read: the chat is gone, not the viewer's, or behind its PIN. */
    refuse: (error: { status: number; text: string }) => void;
}

const path = (url: string) => url.split('?')[0];

// A file's signed address is new with every answer. The one the row holds stays, so that a picture is
// not loaded twice and a recording goes on; a link that ran out is renewed by the runtime.
function keepAddresses(row: Row, held: Row | undefined) {
    if (!held) return;
    const file = row.attachment;
    const old = held.attachment;
    if (file && old && 'url' in file && 'url' in old && path(file.url) === path(old.url)) file.url = old.url;
    const media = row.reply?.media;
    const quoted = held.reply?.media;
    if (media && quoted && path(media.url) === path(quoted.url)) media.url = quoted.url;
    if (row.sender?.avatarUrl && held.sender?.avatarUrl && path(row.sender.avatarUrl) === path(held.sender.avatarUrl)) {
        row.sender.avatarUrl = held.sender.avatarUrl;
    }
}

export function useHistory({ api, holder, conversation, place, atEnd, refuse }: Options) {
    const view = shallowRef<View | null>(null);
    const failed = shallowRef(false);
    const abort = new AbortController();
    const memory = `chat:${conversation}`;
    const base = `/chats/${encodeURIComponent(conversation)}`;
    let unread = '';
    let turn: Promise<unknown> = Promise.resolve();
    let syncWaits = false;

    function keep(current: View) {
        // Never a chat with a PIN or one whose messages disappear, and only its latest messages.
        if (current.head.header.lockable || current.head.header.disappearing) return forget(holder, memory);
        if (current.newer) return;
        remember(holder, memory, {
            view: { ...current, above: false, rows: current.rows.map(row => ({ ...row, startsUnread: false })) },
            unread,
            at: Date.now(),
        } satisfies Kept);
    }

    function show(answer: Answer, kind: Kind): View {
        const held = new Map(view.value?.rows.map(row => [row.id, row]));
        const rows: Shown[] = [];
        for (const day of answer.days) {
            day.rows.forEach((row, index) => {
                keepAddresses(row, held.get(row.id));
                rows.push({ ...row, day: day.label, opensDay: index === 0 });
            });
        }
        unread = answer.unread.cursor;

        return {
            rows,
            window: answer.window,
            older: answer.older,
            newer: answer.newer,
            above: answer.unread.above,
            // Only a sync of a reader who is not at the end counts them.
            unreadBelow: kind === 'sync' ? answer.unreadBelow : answer.newer ? view.value?.unreadBelow ?? 0 : 0,
            head: answer.head,
            changes: answer.changes,
            slots: answer.slots ?? view.value?.slots ?? [],
        };
    }

    async function read(kind: Kind, query: Record<string, string>) {
        const address = kind === 'sync' ? `${base}/sync` : base;
        const search = new URLSearchParams(query).toString();
        let answer: Answer | undefined;
        try {
            answer = await api.get<Answer>(search ? `${address}?${search}` : address, { signal: abort.signal, background: kind === 'sync' });
        } catch (error) {
            if (!(error instanceof UiError)) throw error;
            if ([403, 404, 423].includes(error.status)) {
                forget(holder, memory);
                view.value = null;
                refuse(error);
            }
            // The message that was asked for is gone: what is shown stays.
            else if (!view.value) failed.value = true;

            return;
        }
        // A secret chat is answered with its own page instead.
        if (!answer?.days) return;
        failed.value = false;
        const next = show(answer, kind);
        await place(() => { view.value = next; }, kind, answer.anchor);
        keep(next);
    }

    /** One read at a time: each asks for what the one before it left. */
    function queued(kind: Kind, query: () => Record<string, string> | null) {
        const run = async () => {
            if (abort.signal.aborted) return;
            const asked = query();
            if (asked) await read(kind, asked);
        };
        const next = turn.then(run, run).catch((error: unknown) => {
            if ((error as Error).name !== 'AbortError') throw error;
        });
        turn = next;

        return next;
    }

    const judged = (): Record<string, string> => unread ? { unread } : {};
    const held = () => view.value?.window ? { window: view.value.window, ...judged() } : null;

    return {
        view,
        failed,
        older: () => queued('older', () => {
            const window = view.value?.older ? held() : null;

            return window && { ...window, older: '1' };
        }),
        newer: () => queued('newer', () => {
            const window = view.value?.newer ? held() : null;

            return window && { ...window, newer: '1' };
        }),
        /** Brings what is shown up to date. Asked many times while one waits, it reads once. */
        sync() {
            if (syncWaits || !view.value) return Promise.resolve();
            syncWaits = true;

            return queued('sync', () => {
                syncWaits = false;
                const window = view.value?.window;

                return { ...judged(), ...(window ? { window } : {}), following: atEnd() && !view.value?.newer ? '1' : '0' };
            });
        },
        jump: (id: number) => queued('jump', () => ({ ...judged(), around: String(id) })),
        firstUnread: () => queued('unread', () => ({ ...judged(), around: 'unread' })),
        latest: () => queued('latest', judged),
        /**
         * The first read: what was remembered is drawn at once and then checked; without it the
         * page's own data, or a read. `around` names a message that the chat was opened for.
         */
        async open(initial: Answer | null, around: number | undefined, usable: boolean) {
            const kept = recall<Kept>(holder, memory);
            if (kept && (!usable || around !== undefined || Date.now() - kept.at > FRESH_FOR)) forget(holder, memory);
            else if (kept) {
                unread = '';
                await place(() => { view.value = kept.view; }, 'open', null);

                return queued('sync', () => kept.view.window ? { window: kept.view.window, following: '1' } : {});
            }
            if (initial && around === undefined) {
                const next = show(initial, 'open');
                await place(() => { view.value = next; }, 'open', null);

                return keep(next);
            }

            return queued('open', () => around === undefined ? {} : { around: String(around) });
        },
        stop: () => abort.abort(),
    };
}
