/*
 * What the chat list does with its rows and its scroll position, on either of its screens.
 */

/** The rows of a list that keeps them, and how far each is from the top of what is seen. */
export type Anchor = [id: string, offset: number][];

/** Where the rows in view sit, so a changed list can be put back under the reader. */
export function rowsInView(container: HTMLElement): Anchor {
    const box = container.getBoundingClientRect();
    const rows: Anchor = [];
    for (const row of container.querySelectorAll<HTMLElement>('ul > li[id]')) {
        const at = row.getBoundingClientRect();
        if (at.top >= box.bottom) break;
        if (at.bottom > box.top) rows.push([row.id, at.top - box.top]);
    }

    return rows;
}

/** Scrolls so that the rows that were in view sit where they sat. False where none of them is left. */
export function putBackRows(container: HTMLElement, rows: Anchor): boolean {
    const top = container.getBoundingClientRect().top;
    const moved: number[] = [];
    for (const [id, offset] of rows) {
        const row = container.querySelector('#' + CSS.escape(id));
        if (row) moved.push(row.getBoundingClientRect().top - top - offset);
    }
    if (!moved.length) return false;

    // The median ignores a row that itself jumped to another place.
    moved.sort((a, b) => a - b);
    const shift = moved[Math.floor(moved.length / 2)]!;
    if (Math.abs(shift) >= 1) container.scrollTop += shift;

    return true;
}

/** Brings a row to the middle of its list. A row already in view stays where it is. */
export function revealRow(container: HTMLElement, row: Element, behavior: ScrollBehavior) {
    const box = row.getBoundingClientRect();
    const top = box.top - container.getBoundingClientRect().top + container.scrollTop;
    if (top >= container.scrollTop && top + box.height <= container.scrollTop + container.clientHeight) return;
    container.scrollTo({ top: top - (container.clientHeight - box.height) / 2, behavior });
}

/** Which page the scroll position asks for: the newer rows at the top, the next ones at the bottom. */
export function pageAsked(container: HTMLElement, hasNewer: boolean): 'newer' | 'more' | null {
    if (!container.clientHeight) return null;
    if (container.scrollTop <= 1 && hasNewer) return 'newer';
    // A pending scroll event can fire after filtering has shortened the list.
    if (container.scrollTop <= 0) return null;
    if (container.scrollTop + container.clientHeight < container.scrollHeight - 1) return null;

    return 'more';
}

export function overflows(list: HTMLElement | undefined | null): boolean {
    return !!list && list.scrollHeight > list.clientHeight + 1;
}

/**
 * Whether the end of a list that is in view waits for the reader to scroll. Past its window a
 * list that does not overflow shows both ends at once, and they would undo each other for ever.
 */
export function holdsNextPage(list: HTMLElement | undefined | null, hasNewer: boolean, held: number): boolean {
    // 60 is the server's window: a page past it drops the newest rows.
    return (hasNewer || held + 10 > 60) && !overflows(list);
}

/**
 * Reads the list again once the next chat has waited long enough for a reply. `due` names that
 * moment in seconds, and nothing where no chat waits.
 */
export function replyTimer(due: () => number | null, read: () => Promise<unknown>) {
    let timer: number | undefined;
    // When the list was last asked to judge again, so a clock that runs ahead cannot make it ask at once, for ever.
    let asked = 0;

    const wait = () => {
        clearTimeout(timer);
        const at = due();
        if (!at) return;

        const delay = Math.max(at * 1000 - Date.now() + 1000, asked + 60_000 - Date.now(), 0);
        timer = window.setTimeout(() => {
            // A hidden page asks when it is shown again.
            if (document.hidden) return;
            // A long wait is slept through in hours, without asking the server.
            if (Date.now() < at * 1000) return wait();
            asked = Date.now();
            // Asked again while the server still names the same moment.
            void read().finally(wait);
        }, Math.min(delay, 3_600_000));
    };

    return { wait, stop: () => clearTimeout(timer) };
}
