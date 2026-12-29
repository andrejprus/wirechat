import { disposer } from './disposer';
import { draftPrefix, privateEvent, purgedSince } from './private-storage';
import { newToken } from './token';

// Unsent text, kept in this browser only. The key names the panel, the viewer
// (a hash of guard, participant type and id) and the conversation.

/** `sent` is set while a send is on its way: the text may already have arrived. */
export interface Draft {
    text: string;
    sent?: number;
    /** Participant ids picked for the @names in the text. */
    mentions?: number[];
    /** Names the send of this draft, so that the server stores it once. */
    token?: string;
}

/**
 * The name of the next send of one composer. It stays until the server accepted
 * the send or the composer was emptied, so that a repeat is known as one.
 */
export interface SendName {
    value?: string | undefined;
}

export const draftEvent = 'wirechat:draft';

export const draftKey = (scope: string, conversation: string) => `${draftPrefix}${scope}:${conversation}`;

/** The ids of the chats that this browser holds unsent text for. */
export function draftedChats(scope: string): string[] {
    if (!scope) return [];
    try {
        const own = draftKey(scope, '');
        return Object.keys(window.localStorage).filter(key => key.startsWith(own)).map(key => key.slice(own.length));
    } catch {
        // Storage can be refused: then there are no drafts either.
        return [];
    }
}

export function readDraft(key: string): Draft | null {
    try {
        const draft = JSON.parse(window.localStorage.getItem(key) ?? 'null') as Draft | null;
        return draft && typeof draft.text === 'string' ? draft : null;
    } catch {
        // Storage can be refused, and a value can be anything.
        return null;
    }
}

export function writeDraft(key: string, draft: Draft) {
    try {
        if (draft.text.trim()) window.localStorage.setItem(key, JSON.stringify(draft));
        else window.localStorage.removeItem(key);
    } catch {
        return;
    }
    window.dispatchEvent(new CustomEvent(draftEvent, { detail: { key } }));
}

interface Wire {
    body: string | null;
    mentionIds?: number[];
    media: unknown[];
    files: unknown[];
    $set(field: 'body', value: string, live: false): void;
    $set(field: 'mentionIds', value: number[], live: false): void;
    wasDelivered(token: string, text: string): Promise<boolean>;
    wasSent(text: string, seconds: number): Promise<boolean>;
    markDraft(drafted: boolean): Promise<void>;
}

/** The draft of one open composer. */
export function keepDraft(key: string, input: HTMLTextAreaElement, wire: Wire, name: SendName, marked = false) {
    let timer: ReturnType<typeof setTimeout> | undefined;
    let pending: string | undefined;
    let stopped = false;
    const opened = Date.now();
    // After a logout, leaving this page must not bring the text back.
    // The server only learns whether there is a draft, and only when that changes.
    let known = marked;
    const report = (drafted: boolean) => {
        if (drafted === known) return;
        known = drafted;
        void wire.markDraft?.(drafted)?.catch(() => { known = !drafted; });
    };
    const store = (value: Draft) => {
        if (purgedSince(key, opened)) return;
        writeDraft(key, value);
        report(Boolean(value.text.trim()));
    };
    // The draft found here, until something is typed or sent. A visit can give its text back to the
    // composer by itself, at any time, also after restore() has looked.
    let given = readDraft(key);
    // A draft written before the server was told of drafts.
    if (given) queueMicrotask(() => { if (!stopped) report(true); });

    const draft = (text: string): Draft => ({
        text,
        ...(wire.mentionIds?.length && { mentions: [...wire.mentionIds] }),
        ...(text.trim() && { token: name.value ??= newToken() }),
    });
    const save = () => {
        clearTimeout(timer);
        timer = undefined;
        // While a send is on its way, the stored text is the one being sent.
        if (pending === undefined) store(draft(input.value));
    };
    // Only what was typed here is written: an untouched composer keeps the stored draft.
    const flush = () => { if (timer !== undefined) save(); };
    const typed = () => {
        given = null;
        // An emptied composer gives up what it named. One that is being sent does not.
        if (pending === undefined && !input.value.trim() && !wire.media.length && !wire.files.length) name.value = undefined;
        clearTimeout(timer);
        timer = setTimeout(save, 250);
    };
    const stops = disposer();
    stops.on(input, 'input', typed);
    stops.on(window, 'pagehide', flush);
    stops.on(document, 'livewire:navigating', flush);

    return {
        /** Puts a stored draft into an empty composer. */
        async restore(restored: () => void) {
            const draft = readDraft(key);
            if (!draft) return;
            // Only its own token says that it arrived: the same text can be a new message.
            if (draft.sent !== undefined) {
                let arrived: boolean;
                try {
                    arrived = draft.token
                        ? await wire.wasDelivered(draft.token, draft.text)
                        // A draft from before sends had names: its text and time are all there is.
                        : await wire.wasSent(draft.text, Math.max(0, Math.ceil((Date.now() - draft.sent) / 1000)));
                } catch {
                    // Unknown: better not to offer what may already be in the chat.
                    return;
                }
                if (stopped) return;
                if (arrived) return store({ text: '' });
            }
            if (input.value || wire.body) return;
            name.value = draft.token;
            input.value = draft.text;
            wire.$set('body', draft.text, false);
            if (Array.isArray(draft.mentions)) wire.$set('mentionIds', draft.mentions, false);
            restored();
        },
        sending() {
            clearTimeout(timer);
            timer = undefined;
            pending = input.value;
            // Text that was given back and not touched goes under the name it had.
            if (pending === given?.text) name.value ??= given.token;
            given = null;
            // Not reported: a text on its way is no draft, and the call would share the send's
            // request, whose render a renderless call skips.
            if (!purgedSince(key, opened)) writeDraft(key, { ...draft(pending), sent: Date.now() });
        },
        /** After the response: an accepted text is forgotten, anything typed since stays. */
        settle(accepted: boolean) {
            const submitted = pending;
            if (submitted === undefined) return;
            pending = undefined;
            if (!accepted) {
                const value = draft(input.value || submitted);
                // Still what was sent, so it may have arrived: the next visit asks.
                return store(value.text === submitted ? { ...value, sent: Date.now() } : value);
            }
            const next = wire.body ?? '';
            store(draft(next === submitted ? '' : next));
        },
        /** The server emptied the composer by itself: what it held was stored already. What was typed since is kept. */
        delivered() {
            if (pending !== undefined) return;
            given = null;
            // Under a new name, since the old one is spent.
            store(draft(input.value));
        },
        stop() {
            flush();
            stopped = true;
            stops.dispose();
        },
    };
}

/** Shows "Draft" in the rows of the chat list in place of their preview. */
export function paintDrafts(list: HTMLElement, scope: string, label: string) {
    const paint = () => {
        for (const slot of list.querySelectorAll<HTMLElement>('[data-wc-draft]')) {
            const text = readDraft(draftKey(scope, slot.dataset.wcDraft!))?.text.replace(/\s+/g, ' ').trim().slice(0, 120) ?? '';
            const value = text ? `${label}: ${text}` : '';
            // Writing only a change: the observer below sees every write.
            if (slot.textContent !== value) slot.textContent = value;
            if (slot.hidden === Boolean(value)) slot.hidden = !value;
        }
    };
    const slots = '[data-wc-draft]';
    // Typing and presence rewrite other texts of the rows all the time.
    const observer = new MutationObserver(records => {
        if (records.some(({ target, addedNodes }) => (target as Element).closest?.(slots)
            || Array.from(addedNodes).some(node => node instanceof Element && (node.matches(slots) || node.querySelector(slots))))) paint();
    });
    observer.observe(list, { childList: true, subtree: true });
    const stops = disposer();
    stops.add(() => observer.disconnect());
    const own = draftKey(scope, '');
    stops.on<CustomEvent<{ key: string }>>(window, draftEvent, ({ detail }) => { if (detail.key.startsWith(own)) paint(); });
    stops.on(window, privateEvent, paint);
    // Another tab: no key means the whole storage was cleared.
    stops.on<StorageEvent>(window, 'storage', ({ key }) => { if (key === null || key.startsWith(own)) paint(); });
    paint();

    return stops.dispose;
}
