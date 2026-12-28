import { focusInPlace } from './dom';
import type { Id, Stop } from './alpine';
import { localizeChatTimes } from './local-time';
import { fromEnd } from './scroll';

interface Row {
    id: string;
    day: string;
    html: string;
    revision: string | undefined;
    height: number;
}

interface Range {
    start: number;
    end: number;
}

type Page = 'loadNewer' | 'loadOlder';

interface Position {
    anchorId: string | null;
    anchorOffset: number;
    followBottom: boolean;
    loadingOlder: boolean;
    loadingNewer: boolean;
    capturePagingAnchor(): void;
}

export interface MorphWire {
    $id: string;
    sendAttempt: string | null;
    $hook(name: 'morph', callback: (event: { toEl: HTMLElement }) => void): Stop;
    $hook(name: 'morph.updating', callback: (event: { el: Element; toEl: Element; skip: Stop }) => void): Stop;
    $hook(name: 'morphed', callback: Stop): Stop;
    $interceptAction?(callback: (event: {
        action: { name: string; mergeMetadata?(data: object): void };
        onFinish(handler: Stop): void;
    }) => void): Stop;
    $refresh(): Promise<void>;
    resyncConversation(): Promise<void>;
    $set(field: 'readingHistory', value: boolean, live: false): void;
    $set(field: 'body' | 'editBody', value: string, live: false): void;
    body: string | null;
    files: string[];
    media: string[];
    editBody: string;
    editingMessageId: Id | null;
    loadOlder(): Promise<void>;
    loadNewer(): Promise<void>;
    loadedMessages: Record<string, Id[]>;
    canLoadOlder: boolean;
    canLoadNewer: boolean;
}

const item = ':scope > [data-message-id]';
const reuse = ':scope > template[data-wc-history-reuse]';
const before = ':scope > [data-wc-history-spacer="before"]';
const after = ':scope > [data-wc-history-spacer="after"]';

// Back can retain a visit before its send settles. Keep the outcome
// and flags for changed inputs between visits, never the draft.
interface Selections {
    reply: boolean;
    files: boolean[];
    media: boolean[];
}

interface VisitSend {
    accepted?: boolean;
    finished: Promise<void>;
    unchanged: boolean;
    keep?: Selections;
}

const leavingSends = new Map<string, VisitSend>();

function returningDraft(wire: MorphWire, send: VisitSend) {
    const body = wire.body;
    // A replacement file can occupy a previously submitted position.
    // Compare references only inside this owner, including after another Back.
    const submitted = new Set([
        ...wire.files.filter((_, i) => !send.keep?.files[i]),
        ...wire.media.filter((_, i) => !send.keep?.media[i]),
    ]);
    return {
        reply: send.keep?.reply ?? false,
        remember() {
            if (wire.body !== body) send.unchanged = false;
            send.keep = {
                reply: this.reply,
                files: wire.files.map(file => !submitted.has(file)),
                media: wire.media.map(file => !submitted.has(file)),
            };
            return send.keep;
        },
    };
}

function spacers(root: HTMLElement) {
    const top = root.querySelector<HTMLElement>(before);
    const bottom = root.querySelector<HTMLElement>(after);
    return top && bottom ? { top, bottom } : undefined;
}

// In the owned range a date and a message are keyed siblings. Blade's loop
// comments would otherwise partition the keys differently on a compact page
// and on a local remount. Keep all markers inside each interactive row intact.
function normalize(top: Element, bottom: Element) {
    let node = top.nextSibling;
    while (node && node !== bottom) {
        const next = node.nextSibling;
        if (node.nodeType === 8 || (node.nodeType === 3 && !node.textContent?.trim())) node.remove();
        node = next;
    }
}

// Livewire can detach a keyed holdover and then reinsert the same element.
// That still blurs its controls and pauses media. Align the retained nodes
// in place, leaving a slot for Livewire to create each new date and message.
function align(el: HTMLElement, bottom: Element, next: Row[]) {
    const mounted = new Map([...el.querySelectorAll<HTMLElement>(item)].map(node => [node.dataset.messageId, node]));
    let cursor = bottom;
    for (let i = next.length - 1; i >= 0; i--) {
        const id = next[i]!.id;
        const node = mounted.get(id);
        if (node) {
            cursor = node.previousElementSibling!;
            mounted.delete(id);
        } else {
            cursor.before(document.createComment(''), document.createComment(''));
        }
    }
    // A real eviction or withdrawal must release even a focused action.
    // Keep subsequent scrolling keys in this chat without moving the view.
    const active = document.activeElement;
    for (const node of mounted.values()) {
        if (node.contains(active)) focusInPlace(el);
        node.previousElementSibling!.remove();
        node.remove();
    }
}

function outerHeight(node: HTMLElement, gap: number) {
    const style = getComputedStyle(node);
    return node.getBoundingClientRect().height + parseFloat(style.marginTop) + parseFloat(style.marginBottom) + gap;
}

// A target includes overscan. On a tall screen, expand just enough to avoid
// blank space. Leave more rows in the direction in which the user is moving.
function band(count: number, target: number, first: number, visible: number, direction = 0): Range {
    const size = Math.min(count, Math.max(target, visible + 6));
    const buffer = Math.round((size - visible) * (direction < 0 ? 2 / 3 : direction > 0 ? 1 / 3 : 1 / 2));
    const start = Math.max(0, Math.min(first - buffer, count - size));
    return { start, end: start + size };
}

// Read the detached server response only. A compact response must reconstruct
// the exact new authorized sequence before any cached markup can be used.
function decode(nodes: HTMLElement[], head: Element, tail: Element, previous: Row[], keys: string[]) {
    if (nodes.length !== keys.length) return;
    const known = new Map(previous.map(row => [row.id, row]));
    const incoming: Row[] = [];
    let cursor = head.nextElementSibling;
    for (const [index, node] of nodes.entries()) {
        const { messageId: id, wcHistoryRevision: revision, wcHistoryReuse: match } = node.dataset;
        if (match) {
            const row = known.get(match);
            if (node !== cursor || keys[index] !== match || !row || !revision || row.revision !== revision) return;
            incoming.push(row);
        } else {
            const date = node.previousElementSibling;
            if (!id || id !== keys[index] || !date || date !== cursor || !date.hasAttribute('data-wirechat-local-date-separator') ||
                date.getAttribute('wire:key') !== 'date-' + id || node.getAttribute('wire:key') !== 'msg-' + id) return;
            const day = new Date(date.getAttribute('data-wirechat-local-date') ?? '').toDateString();
            incoming.push({ id, day, revision, html: date.outerHTML + node.outerHTML, height: known.get(id)?.height ?? 0 });
        }
        cursor = node.nextElementSibling;
    }
    return cursor === tail ? incoming : undefined;
}

function fragment(markup: string) {
    // Chromium retains native memory for each video parsed in a template
    // document, even after adoption. Parse only these mounted pairs in the
    // active document. Sources stay deferred until Alpine mounts the row.
    if (markup.includes('<video')) {
        const wrapper = document.createElement('div');
        wrapper.innerHTML = markup;
        const content = document.createDocumentFragment();
        content.append(...wrapper.childNodes);
        return content;
    }
    const template = document.createElement('template');
    template.innerHTML = markup;
    return template.content;
}

// This object belongs to one history controller, outside Alpine's reactive
// graph. Retain pristine server markup, never a detached interactive tree.
export function historyViewport(el: HTMLElement, wire: MorphWire, position: Position, restored: Stop) {
    const target = Number(el.dataset?.wcHistoryViewport);
    const virtual = Number.isInteger(target) && target > 0 && 'ResizeObserver' in window;
    // A custom message template still needs the result of a send that settled
    // while away. Let Livewire keep all its rows and reconcile only the visit.
    if (!wire.$hook || (!virtual && el.dataset?.wcHistoryVisits === undefined)) return;
    const initial = spacers(el);
    if (!initial) return;
    let { top, bottom } = initial;

    let rows: Row[] = [];
    let range = { start: 0, end: 0 };
    let offsets: number[] = [];
    let width = 0;
    let average = 64;
    let separator = 48;
    let changing = false;
    let repair: Page | '$refresh' | undefined;
    let interrupted: { action: Page; cursor: string; missing: string[] } | undefined;
    let waiting = false;
    let refilling = false;
    let restoreDrafts: Stop | undefined;
    let sending: { body: string | null; result: VisitSend } | undefined;
    let returning: ReturnType<typeof returningDraft> | undefined;
    let keepAfterSend: Selections | undefined;
    let stopped = false;
    const confirmed = new WeakSet<Element>();

    function orderedIds() {
        return Object.values(wire.loadedMessages ?? {}).flat().map(String);
    }

    function cursor(action: Page, ids: string[]) {
        if (action === 'loadOlder') return wire.canLoadOlder ? ids[0] : undefined;
        return wire.canLoadNewer ? ids.at(-1) : undefined;
    }

    function startsDay(index: number) {
        return index === 0 || rows[index]?.day !== rows[index - 1]?.day;
    }

    function space(head: HTMLElement, tail: HTMLElement) {
        let total = 0;
        offsets = rows.map((row, i) => {
            const offset = total;
            total += (row.height || average) + (startsDay(i) ? separator : 0);
            return offset;
        });
        // The first mounted date also serves as the sticky label for a day
        // that began above the band. Count that label exactly once.
        const leading = (offsets[range.start] ?? 0) - (startsDay(range.start) ? 0 : separator);
        const trailing = total - (offsets[range.end] ?? total);
        head.style.height = Math.max(0, leading) + 'px';
        tail.style.height = Math.max(0, trailing) + 'px';
    }

    function measure() {
        if (!rows.length || !el.clientWidth || !el.clientHeight) return;
        if (el.clientWidth !== width) {
            for (const row of rows) row.height = 0;
            width = el.clientWidth;
        }
        const gap = parseFloat(getComputedStyle(el).rowGap) || 0;
        const nodes = el.querySelectorAll<HTMLElement>(item);
        let sum = 0;
        for (const [index, node] of nodes.entries()) {
            const row = rows[range.start + index];
            if (!row || row.id !== node.dataset.messageId) return;
            // Zero means not measured. A row pulled up beside its album neighbour really has none.
            row.height = outerHeight(node, gap) || Number.MIN_VALUE;
            sum += row.height;
            if (!index && node.previousElementSibling instanceof HTMLElement) {
                separator = outerHeight(node.previousElementSibling, gap);
            }
        }
        if (sum) average = sum / nodes.length;
        space(top, bottom);
    }

    function protect(next: Range): Range {
        // A selection can span several rows without focusing any of them.
        // Preserve it only while those messages belong to the server window.
        const selection = document.getSelection?.();
        const selected = selection?.rangeCount && !selection.isCollapsed ? selection.getRangeAt(0) : null;
        for (const node of el.querySelectorAll<HTMLElement>(item)) {
            if (!selected?.intersectsNode(node) && !node.contains(document.activeElement) && !node.querySelector('[wire\\:submit]') &&
                ![...node.querySelectorAll('video, audio')].some(media => media instanceof HTMLMediaElement && !media.paused)) continue;
            const index = rows.findIndex(row => row.id === node.dataset.messageId);
            if (index >= 0) {
                next.start = Math.min(index, next.start);
                next.end = Math.max(index + 1, next.end);
            }
        }
        return next;
    }

    function present(first: number, direction = 0, visible = Math.ceil(el.clientHeight / average)) {
        return protect(band(rows.length, target, first, visible, direction));
    }

    // A withdrawal can remove the anchor and more than one adjacent row.
    // Measure a surviving neighbour before aligning the old DOM. Otherwise
    // choosing the first band can leave only a spacer at the reading position.
    function replaceMissingAnchor(keys: string[]) {
        if (!position.anchorId || keys.includes(position.anchorId) || !keys.length ||
            (position.followBottom && !wire.canLoadNewer)) return;
        const mounted = [...el.querySelectorAll<HTMLElement>(item)];
        const index = mounted.findIndex(node => node.dataset.messageId === position.anchorId);
        if (index < 0) return;
        const retained = new Set(keys);
        const survives = (node: HTMLElement) => retained.has(node.dataset.messageId!);
        const next = mounted.slice(index + 1).find(survives) ?? mounted.slice(0, index).reverse().find(survives);
        if (!next) return;
        const rect = next.getBoundingClientRect();
        const top = el.getBoundingClientRect().top;
        position.anchorId = next.dataset.messageId!;
        // A single large attachment can have occupied the entire viewport.
        position.anchorOffset = rect.top < top + el.clientHeight && rect.bottom > top ? rect.top - top : 0;
        changing = true;
    }

    // Hints travel on this one action, never in the Livewire snapshot. Older
    // clients, full refreshes and controllers with no cache get complete rows.
    const stopHints = wire.$interceptAction?.(({ action, onFinish }) => {
        if (action.name === 'sendMessage') {
            // Validation failures and declined sends can both return HTTP 200.
            // Only the server rotates the attempt after accepting a message.
            const attempt = wire.sendAttempt;
            const result: VisitSend = {
                unchanged: true,
                finished: new Promise(resolve => onFinish(() => {
                    if (sending?.result === result) sending = undefined;
                    result.accepted = wire.sendAttempt !== attempt;
                    resolve();
                })),
            };
            sending = { body: wire.body, result };
        }
        if (returning && (action.name === 'setReply' || action.name === 'setQuotedReply')) returning.reply = true;
        if (keepAfterSend && action.name === 'resyncConversation') {
            action.mergeMetadata?.({
                wirechatHistory: { version: 1, afterSend: wire.sendAttempt ?? wire.$id, keep: keepAfterSend },
            });
            keepAfterSend = undefined;
        }
        if (!virtual || changing || repair || (action.name !== 'loadOlder' && action.name !== 'loadNewer')) return;
        const versions = Object.fromEntries(rows.filter(row => row.revision).map(row => [row.id, row.revision]));
        action.mergeMetadata?.({ wirechatHistory: { version: 1, rows: versions } });
    });

    // Before Livewire reconciles children, narrow its incoming tree to the
    // authoritative range. Leave published layouts and nested components alone.
    const stopMorph = wire.$hook('morph', ({ toEl }) => {
        refilling = false;
        if (!virtual) return;
        const source = toEl.querySelector<HTMLElement>('[data-wc-history-viewport]');
        const bounds = source && spacers(source);
        if (bounds && !repair && !waiting) position.capturePagingAnchor();
        const nodes = [...source?.querySelectorAll<HTMLElement>(item + ', ' + reuse) ?? []];
        const old = rows;
        const retry = interrupted;
        interrupted = undefined;
        rows = [];
        changing = !!old.length || !!repair;
        repair = undefined;
        const patch = !!source?.querySelector(reuse);
        if (!bounds || source?.querySelector('[wire\\:id], script')) {
            if (patch) repair = '$refresh';
            return;
        }
        const keys = orderedIds();
        // A failed reversal left the server one page away from the held
        // anchor. A manual move within the missing page still needs that
        // page. A move into the overlap or a changed cursor cancels it.
        if (!waiting && retry && position.anchorId && retry.missing.includes(position.anchorId) && !keys.includes(position.anchorId)
            && retry.cursor === cursor(retry.action, keys)) {
            repair = retry.action;
            return;
        }
        // A reader may reverse direction during a slow request. Only undo a
        // page that evicted the new anchor across its opposite cursor. A
        // deletion inside the overlap, jump or manual tall-screen page stays.
        if (!waiting && position.anchorId && el.scrollHeight > el.clientHeight + 1) {
            const prior = old.findIndex(row => row.id === position.anchorId);
            if (prior >= 0 && !keys.includes(position.anchorId)) {
                const last = old.findIndex(row => row.id === keys.at(-1));
                const first = old.findIndex(row => row.id === keys[0]);
                if (position.loadingOlder && wire.canLoadNewer && last >= 0 && prior > last) repair = 'loadNewer';
                if (position.loadingNewer && wire.canLoadOlder && prior < first) repair = 'loadOlder';
                if (repair) return;
            }
        }
        const { top: head, bottom: tail } = bounds;
        const incoming = decode(nodes, head, tail, old, keys);
        if (!incoming) {
            if (patch) repair = '$refresh';
            return;
        }
        replaceMissingAnchor(keys);
        normalize(top, bottom);
        normalize(head, tail);
        // Even a small window can have fresh revisions for the next page.
        // Keep only the markup decoded from this authorized response.
        if (!patch && nodes.length <= target && !incoming.some(row => row.revision)) {
            // A prepend changes the anchor even before the first spacer is
            // needed. Restore it in the morph, before the next paint.
            changing ||= position.loadingOlder || position.loadingNewer;
            align(el, bottom, incoming);
            return;
        }
        rows = incoming;
        changing = true;
        const anchor = rows.findIndex(row => row.id === position.anchorId);
        const first = position.followBottom && !wire.canLoadNewer ? rows.length : Math.max(0, anchor);
        range = present(first);
        nodes.forEach((node, i) => {
            if (i < range.start || i >= range.end) {
                if (!node.dataset.wcHistoryReuse) node.previousElementSibling!.remove();
                node.remove();
            } else if (node.dataset.wcHistoryReuse) {
                const pair = fragment(rows[i]!.html);
                confirmed.add(pair.lastElementChild!);
                node.replaceWith(pair);
            }
        });
        align(el, bottom, rows.slice(range.start, range.end));
        space(head, tail);
    });

    // Applying a partial list without its missing rows would clamp scrollTop
    // and could expose an unread tail. Hold the old view until the replacement.
    const stopUpdating = virtual ? wire.$hook('morph.updating', ({ el: updating, toEl, skip }) => {
        if (repair && updating === el) return skip();
        // Only a freshly validated server marker can keep an interactive row
        // intact. A full response still reconciles every changed descendant.
        if (confirmed.has(toEl) && updating.parentElement === el &&
            updating.getAttribute('data-message-id') === toEl.getAttribute('data-message-id') &&
            updating.getAttribute('data-wc-history-revision') === toEl.getAttribute('data-wc-history-revision')) skip();
    }) : undefined;

    const stopMorphed = wire.$hook('morphed', () => {
        if (repair) {
            // Correct a reversal or refresh a cache miss once, without hints.
            changing = false;
            if (waiting) return;
            waiting = true;
            const action = repair;
            queueMicrotask(async () => {
                try {
                    if (stopped || !el.isConnected || repair !== action) return;
                    if (action !== '$refresh') wire.$set('readingHistory', true, false);
                    await wire[action]();
                } catch {
                    if (stopped || !el.isConnected || repair !== action) return;
                    // While offline only the held rows can be shown. Collapse
                    // the range of the discarded cache without moving the
                    // reading position. A later resync supplies complete rows.
                    repair = undefined;
                    if (action !== '$refresh') {
                        const ids = orderedIds();
                        const edge = cursor(action, ids);
                        const missing = [...el.querySelectorAll<HTMLElement>(item)]
                            .map(node => node.dataset.messageId!).filter(id => !ids.includes(id));
                        if (edge && missing.length) interrupted = { action, cursor: edge, missing };
                    }
                    top.style.height = bottom.style.height = '0px';
                    restored();
                } finally {
                    waiting = false;
                }
            });
            return;
        }
        // A denied visit never morphs a replacement chat. Restore only
        // after an authorized response, without sending the deferred input
        // on the request checking membership or overwriting later typing.
        restoreDrafts?.();
        restoreDrafts = undefined;
        if (!changing) return;
        changing = false;
        // A Blade conditional can replace even a keyed spacer. Never append
        // rows to a detached boundary left by the previous morph.
        const current = spacers(el);
        if (current) ({ top, bottom } = current);
        else rows = [];
        localizeChatTimes(el);
        restored();
    });

    function insert(at: ChildNode, start: number, end: number) {
        if (end <= start) return;
        at.before(fragment(rows.slice(start, end).map(row => row.html).join('')));
    }

    function mount(next: Range) {
        if (range.start === next.start && range.end === next.end) return;
        const nodes = el.querySelectorAll<HTMLElement>(item);
        for (const [index, node] of nodes.entries()) {
            const i = range.start + index;
            if (i < next.start || i >= next.end) {
                node.previousElementSibling!.remove();
                node.remove();
            }
        }
        insert(el.querySelector(item)?.previousElementSibling ?? bottom, next.start, Math.min(range.start, next.end));
        insert(bottom, Math.max(range.end, next.start), next.end);
        range = next;
        localizeChatTimes(el);
        measure();
    }

    function indexAt(y: number) {
        let index = offsets.length - 1;
        while (index > 0 && offsets[index]! > y) index--;
        return index;
    }

    function scroll(direction: number) {
        if (changing || !rows.length) return;
        const y = el.scrollTop - top.offsetTop;
        const first = indexAt(y);
        const last = indexAt(y + el.clientHeight);
        if (range.end - range.start <= target && (!range.start || first >= range.start + 3) &&
            (range.end === rows.length || last < range.end - 3)) return;

        const next = present(first, direction, last - first + 1);
        const end = fromEnd(el) <= 1;
        const anchor = el.querySelectorAll<HTMLElement>(item)[first - range.start];
        const offset = anchor?.getBoundingClientRect().top;
        const previous = el.scrollTop;
        mount(next);
        if (end) el.scrollTop = el.scrollHeight;
        else if (previous <= 1) el.scrollTop = 0;
        else if (anchor?.isConnected && offset !== undefined) el.scrollTop += anchor.getBoundingClientRect().top - offset;
        else el.scrollTop = previous;
    }

    function reveal(id: Id) {
        if (changing || !rows.length) return;
        const index = rows.findIndex(row => row.id === String(id));
        if (index !== -1) {
            const visible = Math.ceil(el.clientHeight / average);
            mount(present(index - Math.floor(visible / 2), 0, visible));
        }
    }

    function resize() {
        if (changing || !rows.length || !el.clientHeight) return;
        measure();
        // A single large attachment outside the viewport can dominate the
        // mean while many short messages fit on screen. Count the measured
        // span from the saved pixel anchor, even before scrollTop is restored.
        let visible = Math.ceil(el.clientHeight / average);
        let first = rows.findIndex(row => row.id === position.anchorId);
        if (position.followBottom && !wire.canLoadNewer) {
            const last = rows.length - 1;
            const end = offsets[last]! + (rows[last]!.height || average) + (startsDay(last) ? separator : 0);
            first = indexAt(end - el.clientHeight);
            visible = Math.max(visible, rows.length - first);
        } else if (first >= 0) {
            const y = offsets[first]! + (startsDay(first) ? separator : 0) - position.anchorOffset;
            visible = Math.max(visible, indexAt(y + el.clientHeight) - first + 1);
        }
        if (range.end - range.start > target || (range.end < rows.length && first + visible >= range.end) ||
            (range.start && first < range.start)) mount(present(Math.max(0, first), 0, visible));
    }

    // Livewire saves the outgoing markup after this event. A complete
    // ten-row visit can also miss deliveries or lose access while away.
    // A normal Alpine remount within the same page needs no extra request.
    const markVisit = () => {
        el.dataset.wcHistoryVisit = '1';
        if (sending) {
            sending.result.unchanged = sending.body === wire.body;
            leavingSends.set(wire.$id, sending.result);
            // Livewire retains up to ten visits in this document.
            if (leavingSends.size > 10) leavingSends.delete(leavingSends.keys().next().value!);
        } else {
            returning?.remember();
        }
        // A deferred wire:model can differ from Livewire's last response.
        // Keep it only in this visit, scoped to this component and viewer.
        if (typeof wire.body === 'string') el.dataset.wcHistoryBody = wire.body;
        if (wire.editingMessageId != null) el.dataset.wcHistoryEdit = wire.editBody;
    };
    document.addEventListener('livewire:navigating', markVisit);

    function resume() {
        const visit = el.dataset.wcHistoryVisit === '1';
        let draft = el.dataset.wcHistoryBody;
        const edit = el.dataset.wcHistoryEdit;
        const send = visit ? leavingSends.get(wire.$id) : undefined;
        const attempt = wire.sendAttempt;
        let expectedBody = wire.body;
        delete el.dataset.wcHistoryBody;
        delete el.dataset.wcHistoryEdit;
        if (visit) {
            const { editBody, editingMessageId } = wire;
            restoreDrafts = () => {
                if (draft !== undefined && draft !== expectedBody && wire.body === expectedBody) wire.$set('body', draft, false);
                if (edit !== undefined && edit !== editBody && wire.editBody === editBody &&
                    editingMessageId != null && wire.editingMessageId === editingMessageId) wire.$set('editBody', edit, false);
            };
        }
        const anchor = el.dataset.wcHistoryAnchor;
        const offset = Number(el.dataset.wcHistoryOffset);
        delete el.dataset.wcHistoryVisit;
        delete el.dataset.wcHistoryAnchor;
        delete el.dataset.wcHistoryOffset;
        const ids = orderedIds();
        if (anchor && ids.includes(anchor) && Number.isFinite(offset)) {
            position.anchorId = anchor;
            position.anchorOffset = offset;
            wire.$set('readingHistory', true, false);
        }
        // Livewire navigation restores just the mounted DOM. The markup of
        // the missing rows belonged to the previous controller. Discard its
        // empty space and resync once. A plain refresh would leave the
        // delivery watermark stale if messages arrived during the visit.
        if (!visit && (!virtual || ids.length <= el.querySelectorAll(item).length)) return;
        // Until it arrives both edges of the held band are local. Keep
        // capturing movement without paging across an absent row.
        refilling = true;
        top.style.height = bottom.style.height = '0px';
        return async () => {
            if (stopped || !el.isConnected || !refilling) return;
            try {
                if (send) {
                    returning = returningDraft(wire, send);
                    if (send.accepted === undefined) {
                        // Never postpone the access check behind a slow send.
                        // Restore inputs only once its final outcome is known.
                        const restore = restoreDrafts;
                        restoreDrafts = undefined;
                        await Promise.all([wire.resyncConversation(), send.finished]);
                        if (stopped || !el.isConnected) return;
                        restoreDrafts = restore;
                    }
                    if (wire.sendAttempt !== attempt) return;
                    if (send.accepted) {
                        keepAfterSend = returning.remember();
                        if (wire.body !== expectedBody) draft = wire.body ?? undefined;
                        else if (send.unchanged) draft = undefined;
                        expectedBody = null;
                    }
                }
                await wire.resyncConversation();
            } catch {
                // The held rows remain usable until the next reconnect.
            } finally {
                if (send && !stopped && el.isConnected && leavingSends.get(wire.$id) === send) {
                    leavingSends.delete(wire.$id);
                }
                returning = undefined;
                keepAfterSend = undefined;
                refilling = false;
            }
        };
    }

    function destroy() {
        // wire:navigate tears down Alpine before retaining the outgoing
        // document. Keep only the reading position on that history element.
        if (el.isConnected && !position.followBottom && position.anchorId) {
            el.dataset.wcHistoryAnchor = position.anchorId;
            el.dataset.wcHistoryOffset = String(position.anchorOffset);
        }
        stopped = true;
        restoreDrafts = undefined;
        document.removeEventListener('livewire:navigating', markVisit);
        interrupted = undefined;
        stopHints?.();
        stopMorph();
        stopUpdating?.();
        stopMorphed();
        rows = [];
        offsets = [];
    }

    return {
        scroll, resize, reveal, resume, destroy,
        get recovering() { return !!repair; },
        get pagingBlocked() { return refilling || !!repair; },
    };
}
