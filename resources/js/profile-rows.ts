import { component } from './wirechat/alpine';
import { askConfirm } from './wirechat/ask';

type Row = Record<string, string | number | boolean>;

interface Wire {
    details: Record<string, string | null>;
}

function parse(text: string): Row[] {
    try {
        const rows: unknown = JSON.parse(text || '[]');
        return Array.isArray(rows) ? rows as Row[] : [];
    } catch {
        return [];
    }
}

/** A list of profile entries, written to the form as one JSON text. */
export function appRows() {
    // The text that the rows already stand for.
    let held: string | null = null;

    return component<Wire>()({
        rows: [] as Row[],

        get field(): string { return this.$root.dataset.field!; },
        get max(): number { return Number(this.$root.dataset.max); },

        /** Also after Discard, which puts the old text back. */
        read(text: string | null | undefined) {
            const next = text ?? this.$root.dataset.value ?? '';
            if (next === held) return;
            held = next;
            this.rows = parse(next);
        },
        reset() {
            held = null;
            this.read(this.$wire.details[this.field] ?? '');
        },
        write() {
            // An entry that was only added and left empty changes nothing.
            const filled = this.rows.filter(row => Object.values(row).some(value => value !== '' && value !== false));
            held = filled.length ? JSON.stringify(filled) : '';
            this.$wire.details[this.field] = held;
        },
        add() {
            if (this.rows.length < this.max) this.rows.push({});
        },
        async remove(index: number, button: HTMLElement) {
            const row = this.rows[index];
            const confirmed = await askConfirm({
                message: this.$root.dataset.question!,
                label: this.$root.dataset.remove!,
                danger: true,
                owner: button,
            });
            // Discard may have replaced the rows while the question was open.
            if (!confirmed || this.rows[index] !== row) return;
            this.rows.splice(index, 1);
            this.write();
        },
        /** A job held now has no last year. */
        ended(row: Row, column: string): boolean {
            return column === 'to' && row.current === true;
        },
    });
}
