import { component } from './alpine';
import { disposer } from './disposer';

interface Member {
    id: number;
    name: string;
    username?: string | null;
    avatar?: string | null;
}

type Field = 'mentionIds' | 'editMentionIds';

interface Wire {
    mentionIds: number[];
    editMentionIds: number[];
    $set(field: Field, value: number[], live: false): void;
    mentionCandidates(search: string): Promise<Member[]>;
}

/**
 * The "@..." the caret stands at the end of. Names may hold spaces, so up to
 * three of them belong to the search; nothing found closes the list.
 */
export function mentionAt(value: string, caret: number): { from: number; search: string } | null {
    const before = value.slice(0, caret);
    const from = before.lastIndexOf('@');
    if (from < 0 || (from > 0 && !/[\s([{"']/.test(before[from - 1]!))) return null;
    const search = before.slice(from + 1);
    if (search.length > 40 || /^\s|\n|\s\s/.test(search) || search.split(' ').length > 4) return null;
    return { from, search };
}

/** Suggestions for "@name" in the composer of a group and in the box that edits a message. */
export function wirechatMentions() {
    const stops = disposer();
    let timer: ReturnType<typeof setTimeout> | undefined;
    let asked = 0;
    let input: HTMLTextAreaElement;
    let picked: Field = 'mentionIds';
    let at: ReturnType<typeof mentionAt> = null;
    /** Where a name was just put in, or the list was dismissed. */
    let done: { from: number; text: string } | undefined;

    return component<Wire>()({
        open: [] as Member[],
        /** What the list draws: it keeps the last names while it fades out. */
        rows: [] as Member[],
        active: 0,
        listId: '',
        init() {
            const form = this.$el.closest('form');
            const field = form?.querySelector<HTMLTextAreaElement>('textarea[name=message], textarea[data-wc-mention-input]');
            if (!form || !field) return;
            input = field;
            picked = this.$el.dataset?.wcMentionField === 'editMentionIds' ? 'editMentionIds' : 'mentionIds';
            this.listId = `${input.id}-mentions`;
            input.setAttribute('aria-autocomplete', 'list');

            const look = () => {
                at = mentionAt(input.value, input.selectionStart);
                if (!at) done = undefined;
                if (!at || (done && done.from === at.from && `@${at.search}`.startsWith(done.text))) return this.close();
                clearTimeout(timer);
                const { search } = at;
                const request = ++asked;
                timer = setTimeout(() => void this.$wire.mentionCandidates(search).then(found => {
                    // Only the answer to what is still typed.
                    if (request !== asked || !input.isConnected) return;
                    this.show(found);
                }, () => {
                    if (request === asked) this.close();
                }), 150);
            };
            // Captured on the form, so these keys reach neither sending nor the chat.
            const keys = (event: KeyboardEvent) => {
                if (event.target !== input || !this.open.length || event.isComposing || event.keyCode === 229) return;
                const step = event.key === 'ArrowDown' ? 1 : event.key === 'ArrowUp' ? -1 : 0;
                if (step) this.highlight((this.active + step + this.open.length) % this.open.length);
                else if ((event.key === 'Enter' && !event.shiftKey) || (event.key === 'Tab' && !event.shiftKey)) this.pick(this.active);
                else if (event.key === 'Escape') {
                    if (at) done = { from: at.from, text: '@' };
                    this.close();
                } else return;
                event.preventDefault();
                event.stopPropagation();
            };
            const moved = (event: KeyboardEvent) => {
                if (['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) look();
            };
            const leave = () => this.close();
            stops.on(form, 'keydown', keys, { capture: true });
            stops.on(input, 'input', look);
            stops.on(input, 'click', look);
            stops.on(input, 'keyup', moved);
            stops.on(input, 'blur', leave);
        },
        destroy() {
            clearTimeout(timer);
            asked++;
            stops.dispose();
        },
        optionId(index: number) {
            return `${this.listId}-${index}`;
        },
        show(members: Member[]) {
            this.open = members;
            if (members.length) this.rows = members;
            this.highlight(0);
        },
        highlight(index: number) {
            this.active = index;
            input.setAttribute('aria-expanded', String(this.open.length > 0));
            if (!this.open.length) return input.removeAttribute('aria-activedescendant');
            input.setAttribute('aria-controls', this.listId);
            input.setAttribute('aria-activedescendant', this.optionId(index));
        },
        close() {
            clearTimeout(timer);
            asked++;
            if (this.open.length) this.show([]);
        },
        pick(index: number) {
            const member = this.open[index];
            if (!member || !at) return;
            const ids = this.$wire[picked] ?? [];
            if (!ids.includes(member.id)) this.$wire.$set(picked, [...ids, member.id], false);
            // The nickname tells apart people of the same name.
            const label = `@${member.username || member.name}`;
            done = { from: at.from, text: label };
            input.setRangeText(`${label} `, at.from, input.selectionStart, 'end');
            this.close();
            // Tells the deferred model, the draft and the height of the field.
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.focus();
        },
    });
}
