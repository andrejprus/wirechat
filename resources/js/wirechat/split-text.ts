// Cuts a long text into messages, for the counter of the composer. The server does the
// cutting that counts, in app/Support/MessageSplitter.php: change them together.

/** Added to a part that ends inside a code block. */
const closingFence = '\n```';
/** Where words end. Not the no-break space. */
const spaces = [' ', '\t', '\n', '　'];
const links = /(?:https?:\/\/|www\.)\S+|[^\s@]+@[^\s@]+\.[^\s@]+|\[[^\]\n]*\]\([^)\s]*\)/gu;
const formatting = /`[^`\n]+`|\*\*[^\n]+?\*\*|__[^\n]+?__|~~[^\n]+?~~/gu;

interface Fence { start: number; body: number; end: number; stop: number; opening: string }

export const textLength = (text: string) => Array.from(text).length;

function fencesOf(text: string, limit: number): Fence[] {
    const lines = Array.from(text.matchAll(/^[ \t]*```[^\n]*/gm));
    const fences: Fence[] = [];
    for (let index = 0; index + 1 < lines.length; index += 2) {
        const [opening, closing] = [lines[index]!, lines[index + 1]!];
        if (textLength(opening[0]) * 2 < limit) {
            fences.push({
                start: opening.index, body: opening.index + opening[0].length + 1,
                end: closing.index - 1, stop: closing.index + closing[0].length, opening: opening[0].trimEnd(),
            });
        }
    }
    return fences;
}

function protectedRanges(text: string, limit: number): [number, number][] {
    return [links, formatting].flatMap(pattern => Array.from(text.matchAll(pattern))
        .filter(found => pattern !== formatting || textLength(found[0]) <= limit)
        .map((found): [number, number] => [found.index, found.index + found[0].length]));
}

/** 4 between paragraphs, 3 between lines, 2 between sentences, 1 between words. */
function quality(clusters: string[], at: number): number {
    const before = clusters[at - 1]!;
    const after = clusters[at]!;
    if (before === '\n' && (after === '\n' || clusters[at - 2] === '\n')) return 4;
    if (before === '\n' || after === '\n') return 3;
    if ('。！？'.includes(before)) return 2;
    const spaced = spaces.includes(before);
    if (spaced && ['.', '!', '?', '…'].includes(clusters[at - 2] ?? '')) return 2;
    return spaced ? 1 : 0;
}

function choose(best: (number | undefined)[], lengths: number[], from: number, limit: number) {
    for (let level = 4; level > 0; level--) {
        const at = best[level];
        if (at !== undefined && (lengths[at]! - lengths[from]!) * 2 >= limit) return at;
    }
    const spaced = best.slice(1).filter((at): at is number => at !== undefined);
    if (spaced.length && (lengths[Math.max(...spaced)]! - lengths[from]!) * 4 >= limit) return Math.max(...spaced);
    const any = best.filter((at): at is number => at !== undefined);
    return any.length ? Math.max(...any) : null;
}

/** Null when the text needs more than `maxParts` messages. */
export function splitText(draft: string, limit: number, maxParts: number): string[] | null {
    // What trails a text that has to be cut would make an empty message of its own.
    const text = textLength(draft) > limit ? draft.trimEnd() : draft;
    const total = textLength(text);
    if (total <= limit) return [text];
    if (total > limit * maxParts) return null;

    const segments = Array.from(new Intl.Segmenter().segment(text));
    const clusters = segments.map(({ segment }) => segment);
    const offsets = segments.map(({ index }) => index);
    const count = clusters.length;
    const lengths = [0];
    for (const cluster of clusters) lengths.push(lengths[lengths.length - 1]! + textLength(cluster));

    const fences = fencesOf(text, limit);
    const ranges = protectedRanges(text, limit);
    const fenceAt = (offset: number) => fences.find(fence => offset > fence.body && offset < fence.end);
    const forbidden = (offset: number) => ranges.some(([start, stop]) => offset > start && offset < stop)
        || fences.some(({ start, body, end, stop }) => (offset > start && offset <= body) || (offset >= end && offset < stop));

    const parts: string[] = [];
    let prefix = '';
    let from = 0;

    while (from < count) {
        const used = textLength(prefix);
        if (used + lengths[count]! - lengths[from]! <= limit) {
            const rest = text.slice(offsets[from]);
            if (rest.trim()) parts.push(prefix + rest);
            break;
        }

        const best: (number | undefined)[] = [];
        for (let at = from + 1; at < count && used + lengths[at]! - lengths[from]! <= limit; at++) {
            const offset = offsets[at]!;
            const fence = fenceAt(offset);
            const length = used + lengths[at]! - lengths[from]! + (fence ? closingFence.length : 0);
            if (length > limit || forbidden(offset)) continue;
            const level = quality(clusters, at);
            best[fence && level < 3 ? 0 : level] = at;
        }

        const to = choose(best, lengths, from, limit);
        if (to === null) return null;

        let piece = prefix + text.slice(offsets[from], offsets[to]);
        const fence = fenceAt(offsets[to]!);
        from = to;
        if (fence) {
            piece = piece.replace(/\n$/, '') + closingFence;
            prefix = fence.opening + '\n';
            if (clusters[from] === '\n') from++;
        } else {
            piece = piece.trimEnd();
            prefix = '';
            while (from < count && clusters[from] === '\n') from++;
        }

        if (piece.trim()) parts.push(piece);
        if (parts.length >= maxParts && from < count) return null;
    }

    return parts;
}
