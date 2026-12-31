/*
 * What the chat list holds, and the four ways it reads it (GET chats): from the top, again as far
 * as it is held, with the rows below and with those above the window.
 */

import { ref, shallowRef } from 'vue';
import { UiError, type Owner } from '../../core/errors';
import type { client } from '../../core/http';
import { recall, remember } from '../../core/memory';
import type { SlotEntry } from '../../core/slots';

export interface Row {
    id: number | string;
    /** Null where the list opens the chat itself instead of a page. */
    url: string | null;
    title: string | null;
    avatarUrl: string | null;
    group: boolean;
    self: boolean;
    disappearing: boolean;
    secret: boolean;
    locked: boolean;
    muted: boolean;
    owesReply: boolean;
    waiting: boolean;
    online: boolean;
    typing: boolean;
    status: { emoji: string | null; text: string; left: number | null } | null;
    line: {
        prefix: 'you' | 'sender' | 'none' | null;
        sender: string | null;
        text: string;
        receipt: 'sent' | 'delivered' | 'read' | null;
        sentAt: number | null;
        time: string;
    } | null;
    unread: { count: number | null; mine: boolean } | null;
}

export interface Header {
    shows: boolean;
    heading: string | null;
    search: boolean;
    messageSearch: object | null;
    newChat: boolean;
    homeUrl: string | null;
    settings: boolean;
    requests: boolean;
    pendingRequests: number;
    createGroups: boolean;
    contactLists: boolean;
    menu: boolean;
    singleAction: boolean;
}

export interface Chips {
    all: boolean;
    lists: { id: number; name: string; icon: string; colour: string; nested: boolean; pressed: boolean }[];
    archive: { pressed: boolean } | null;
}

export type Chosen = number | 'archive';

export interface Empty {
    icon: 'search' | 'chat';
    title: string;
    hint: string | null;
}

interface Paged {
    rows: Row[];
    unreadIndicator: string | null;
    more: string | null;
    window: string | null;
    newer: boolean;
    waitingDue: number | null;
    empty: Empty | null;
}

interface Whole {
    search: string | null;
    list: Chosen;
    header: Header;
    chips: Chips | null;
    changes: { url: string | null; digest: string | null; channels: string };
}

/** What a read answers. Paging leaves out what the rows stand under. */
export type Reply = Paged & Partial<Whole> & { replace: boolean; slots?: SlotEntry[] };

export type Shown = Paged & Whole & { slots: SlotEntry[] };

export type Kind = 'fresh' | 'refresh' | 'more' | 'newer';

/** Rows added at a time, and the fewest that a reload asks for. */
const PAGE = 10;

function merge(previous: Shown | null, { replace, ...reply }: Reply): Shown | null {
    const held = previous?.rows ?? [];
    const ids = new Set(held.map(row => row.id));
    const paged: Paged = {
        rows: replace ? reply.rows : [...held, ...reply.rows.filter(row => !ids.has(row.id))],
        unreadIndicator: reply.unreadIndicator,
        more: reply.more,
        window: reply.window,
        newer: reply.newer,
        waitingDue: reply.waitingDue,
        empty: replace ? reply.empty : previous?.empty ?? null,
    };

    if (!reply.header) return previous && { ...previous, ...paged };

    return {
        ...paged,
        search: reply.search ?? null,
        list: reply.list!,
        header: reply.header,
        chips: reply.chips ?? null,
        changes: reply.changes!,
        // A reload of the rows that are held leaves what the application put into the list.
        slots: reply.slots ?? previous?.slots ?? [],
    };
}

export interface ListOptions {
    api: ReturnType<typeof client>;
    holder: Pick<Owner, 'panel' | 'viewer'>;
    initial: Reply | null;
    /** The chat that is open beside the list. */
    selected: () => number | string | null;
    /** Puts a reply on the screen, and keeps the reader where they are. */
    place: (change: () => void, kind: Kind) => Promise<void>;
}

export function useList({ api, holder, initial, selected, place }: ListOptions) {
    const shown = shallowRef<Shown | null>(initial ? merge(null, initial) : recall<Shown>(holder, 'chats') ?? null);
    const failed = ref(false);
    /** What the next read asks for. A null list is the viewer's default one. */
    const wanted: { search: string; list: Chosen | null } = { search: shown.value?.search ?? '', list: shown.value?.list ?? null };

    let reading: AbortController | undefined;
    /** Something changed while a read was on its way: it is read once more. */
    let owed = false;

    function query(kind: Kind) {
        const params = new URLSearchParams();
        const held = shown.value;
        const open = selected();
        if (wanted.search) params.set('search', wanted.search);
        if (wanted.list !== null) params.set('list', String(wanted.list));
        if (open !== null) params.set('selected', String(open));
        if (kind === 'more' && held?.more) params.set('more', held.more);
        if (kind === 'newer' && held?.window) params.set('newer', held.window);
        if (kind === 'refresh' && held?.window) {
            params.set('window', held.window);
            params.set('depth', String(Math.max(held.rows.length, PAGE)));
        }

        return params.toString();
    }

    /**
     * One read at a time: another search or list drops the one on its way, a reload waits for
     * it, and a page is not asked for meanwhile. False where nothing was read.
     */
    async function read(kind: Kind, background = false): Promise<boolean> {
        if (reading) {
            if (kind === 'fresh') reading.abort();
            else {
                if (kind === 'refresh') owed = true;

                return false;
            }
        }

        const controller = reading = new AbortController();
        const params = query(kind);
        try {
            const reply = await api.get<Reply>(params ? `/chats?${params}` : '/chats', { signal: controller.signal, background });
            await place(() => {
                shown.value = merge(shown.value, reply);
                if (shown.value) remember(holder, 'chats', shown.value);
                failed.value = false;
            }, kind);

            return true;
        } catch (error) {
            if ((error as Error).name === 'AbortError') return false;
            // The rows were read for another search or list than the server now has: from the top.
            if (error instanceof UiError && error.status === 409 && kind !== 'fresh') {
                reading = undefined;

                return read('fresh', background);
            }
            if (kind === 'fresh') failed.value = true;
            throw error;
        } finally {
            if (reading === controller) {
                reading = undefined;
                if (owed) {
                    owed = false;
                    void read('refresh', true).catch(ignore);
                }
            }
        }
    }

    function abort() {
        owed = false;
        reading?.abort();
        reading = undefined;
    }

    return { shown, failed, wanted, read, abort };
}

/** A refusal was dealt with where it was read; anything else is a fault and goes on. */
export function ignore(error: unknown) {
    if (!(error instanceof UiError) && (error as Error).name !== 'AbortError') throw error;
}
