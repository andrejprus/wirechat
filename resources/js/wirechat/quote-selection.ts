/*
 * The quoted part of a message. Offsets count characters, as the server does,
 * not the UTF-16 units of the browser's strings.
 */

export interface Selected {
    id: string;
    text: string;
    offset: number;
}

export const characters = (text: string) => Array.from(text).length;

/** What is selected inside the text of one message of this list. */
export function selectedQuote(list: Element): Selected | undefined {
    const selection = window.getSelection();
    if (!selection || selection.isCollapsed || !selection.rangeCount) return;
    const range = selection.getRangeAt(0);
    const start = range.startContainer;
    const body = (start instanceof Element ? start : start.parentElement)?.closest('[data-wc-text]');
    const id = body?.closest<HTMLElement>('[data-message-id]')?.dataset.messageId;
    if (!body || !id || !list.contains(body)) return;

    // A triple click ends behind the text: cut the selection where the text ends.
    const own = range.cloneRange();
    if (!body.contains(own.endContainer)) own.setEnd(body, body.childNodes.length);
    const before = document.createRange();
    before.setStart(body, 0);
    before.setEnd(own.startContainer, own.startOffset);
    const text = own.toString();

    return text.trim() ? { id, text, offset: characters(before.toString()) } : undefined;
}

/** Where the quote stands in the text now, in the browser's units; -1 when an edit removed it. */
export function locateQuote(body: string, text: string, offset: number): number {
    const start = Array.from(body).slice(0, offset).join('').length;

    return body.startsWith(text, start) ? start : body.indexOf(text);
}

/** Highlights the quote in a message row. Returns what takes the highlight away. */
export function markQuote(row: Element, quote: Selected): (() => void) | undefined {
    const body = row.querySelector('[data-wc-text]');
    if (!body || typeof CSS === 'undefined' || !('highlights' in CSS)) return undefined;
    const start = locateQuote(body.textContent ?? '', quote.text, quote.offset);
    if (start < 0) return undefined;

    const range = document.createRange();
    const walker = document.createTreeWalker(body, NodeFilter.SHOW_TEXT);
    let position = 0;
    let started = false;
    for (let node = walker.nextNode() as Text | null; node; node = walker.nextNode() as Text | null) {
        const end = position + node.length;
        if (!started && start < end) {
            range.setStart(node, start - position);
            started = true;
        }
        if (started && start + quote.text.length <= end) {
            range.setEnd(node, start + quote.text.length - position);
            const highlight = new Highlight(range);
            CSS.highlights.set('wc-quote', highlight);

            // A later quote replaces this one: its highlight is not ours to remove.
            return () => { if (CSS.highlights.get('wc-quote') === highlight) CSS.highlights.delete('wc-quote'); };
        }
        position = end;
    }

    return undefined;
}
