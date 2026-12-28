import { component } from './alpine';
import { splitText, textLength } from './split-text';

/** The counter above the composer: how long the text is and how many messages it makes. */
export function wirechatSplitCounter() {
    return component<{ body: string | null }>()({
        text: '',
        visible: false,
        over: false,
        init() {
            const { limit, parts, labels, tooLong } = this.$el.dataset;
            const max = Number(limit);
            const most = Number(parts);
            const sentences = JSON.parse(labels ?? '{}') as Record<string, string>;
            // An effect also sees what no input event tells: a restored draft, a sent text.
            this.$watch('$wire.body', () => this.count(max, most, sentences, tooLong ?? ''));
            this.count(max, most, sentences, tooLong ?? '');
        },
        count(max: number, most: number, sentences: Record<string, string>, tooLong: string) {
            const body = this.$wire.body ?? '';
            const length = textLength(body);
            this.visible = length > max * 0.8;
            if (!this.visible) return;
            const messages = length > max ? splitText(body, max, most) : [body];
            this.over = messages === null;
            const note = messages === null ? tooLong : sentences[messages.length];
            this.text = `${length} / ${length > max ? max * most : max}${note ? ` · ${note}` : ''}`;
        },
    });
}

/** A long message, shown in part until asked for. */
export function wirechatClamp() {
    return component()({
        open: false,
        toggle() {
            this.open = !this.open;
            // Folding a long text away must not leave the reader far below it.
            if (!this.open) this.$nextTick(() => this.$root.scrollIntoView({ block: 'nearest' }));
        },
    });
}
