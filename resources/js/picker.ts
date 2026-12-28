import { component } from './wirechat/alpine';
import { timeZone } from './wirechat/locale';
import { getJson } from './wirechat/request';

interface Option {
    value: string;
    label: string;
    note?: string;
    group?: string;
    flag?: string;
    icon?: string;
    emoji?: string;
}

interface Wire {
    details: Record<string, string | null>;
    $set(name: string, value: string, live: boolean): void;
}

interface Refs {
    input: HTMLInputElement;
    list: HTMLElement;
}

/** Only the cities of a large country are too many to show at once. */
const MANY_CITIES = 100;

/** "Šiauliai" is found by "siauliai": marks and case do not count. */
export function folded(text: string): string {
    return text.normalize('NFD').replace(/\p{M}/gu, '').replace(/[łŁ]/g, 'l').replace(/[đĐ]/g, 'd').replace(/ø/gi, 'o').toLowerCase();
}

/** The words of a comma separated value, one of each however it is written. */
export function words(value: string): string[] {
    const found = new Map<string, string>();
    for (const part of value.split(/[,\n;]/)) {
        const word = part.trim().replace(/\s+/g, ' ');
        if (word && !found.has(word.toLowerCase())) found.set(word.toLowerCase(), word);
    }
    return [...found.values()];
}

/** How well an option answers a query. Lower is better, null does not match. */
export function rank(query: string, value: string, label: string, note: string): number | null {
    const [code, name, other] = [value.toLowerCase(), folded(label), folded(note)];
    if (code === query) return 0;
    // An English name given whole is as good as the start of the shown one.
    if (name.startsWith(query) || `${other} `.startsWith(`${query} `)) return 1;
    if (other.startsWith(query) || ` ${name} ${other}`.includes(` ${query}`)) return 2;
    return `${name} ${other} ${code}`.includes(query) ? 3 : null;
}

/** A combobox over a list that the server sends once, when it is first needed. */
export function appPicker() {
    let options: Option[] | null = null;
    // The emoji of the stored names, resolved by the page.
    let emojis: Map<string, string> | null = null;
    let loaded = '';
    // The list is read many times while it is drawn. It is filtered once.
    let found: { key: string; options: Option[] } | null = null;
    // The country or city the form last knew of.
    let settled = '';
    // The stored value and the label that the server printed for it.
    let printed: Option | null = null;

    return component<Wire, { $refs: Refs }>()({
        value: '',
        query: '',
        open: false,
        active: -1,
        /** The text of the field was just selected. */
        fresh: false,
        /** Raised when a list arrives, so that what is shown is filtered again. */
        revision: 0,

        get field(): string { return this.$root.dataset.field!.replace('details.', ''); },
        get free(): boolean { return this.$root.dataset.free === '1'; },
        get multi(): boolean { return this.$root.dataset.multi === '1'; },
        get tags(): string[] { return words(this.value); },
        get activeId(): string | null { return this.open && this.active >= 0 ? this.optionId(this.active) : null; },

        get placeholder(): string {
            const detect = this.$root.dataset.detect;
            if (detect) return `${detect} (${timeZone()})`;
            return this.multi && !this.tags.length ? (this.$refs.input?.dataset.hint ?? '') : '';
        },

        get shown(): Option[] {
            if (!this.open || !this.revision) return [];
            const query = folded(this.query.trim());
            const key = JSON.stringify([this.revision, query, this.value]);
            if (found?.key === key) return found.options;

            const taken = this.multi ? new Set(this.tags.map(tag => tag.toLowerCase())) : null;
            // The same entry chosen in another language has the same emoji.
            const entries = this.multi ? this.entries() : null;
            const detect = this.$root.dataset.detect;
            const matches: { option: Option; rank: number }[] = [];
            for (const option of options ?? []) {
                if (taken?.has(option.value.toLowerCase()) || (option.emoji && entries?.has(option.emoji))) continue;
                const score = query ? rank(query, option.value, option.label, option.note ?? '') : 0;
                // Time zones keep their order, so that each heading stays one. A
                // search through the interests puts the best match first instead.
                if (score !== null) matches.push({ option, rank: option.group && !this.multi ? 0 : score });
            }
            matches.sort((a, b) => a.rank - b.rank);
            let shown = matches.map(match => match.option);
            if (this.field === 'city') shown = shown.slice(0, MANY_CITIES);
            if (detect && !query) shown.unshift({ value: '', label: this.placeholder });
            found = { key, options: shown };
            return shown;
        },

        /** The flag of the stored country, not shown beside a query being typed. */
        get flag(): string {
            if (this.field !== 'country_code' || (this.open && this.query)) return '';
            const code = this.value.toUpperCase();
            return /^[A-Z]{2}$/.test(code) ? String.fromCodePoint(...[...code].map(letter => 0x1F1A5 + letter.charCodeAt(0))) : '';
        },

        /** The icon of the chosen occupation. An own value gets the common one. */
        get icon(): string {
            const value = this.value.toLowerCase();
            if (!this.$root.dataset.icons || !value) return '';
            const listed = this.revision ? options?.find(option => option.value.toLowerCase() === value) : undefined;
            if (listed?.icon) return listed.icon;
            // The page resolved the stored value, also one chosen in another language.
            return value === this.$root.dataset.value!.toLowerCase() ? this.$root.dataset.icon! : 'other';
        },

        iconHref(icon: string): string {
            return icon ? `#${this.$root.dataset.icons}${icon}` : '';
        },

        /** The emoji of a chip. An own word gets the common one. */
        emoji(tag: string): string {
            const name = tag.toLowerCase();
            emojis ??= new Map(Object.entries<string>(JSON.parse(this.$root.dataset.emoji || '{}')));
            const listed = this.revision ? options?.find(option => option.value.toLowerCase() === name)?.emoji : undefined;
            return listed ?? emojis.get(name) ?? '🏷️';
        },

        /** The emoji of the chosen suggestions; an own word has none of its own. */
        entries(): Set<string> {
            return new Set(this.tags.map(tag => this.emoji(tag)).filter(emoji => emoji !== '🏷️'));
        },

        optionId(index: number): string {
            return `${this.$refs.list.id}-${index}`;
        },

        heading(index: number): boolean {
            if (this.multi && this.query.trim()) return false;
            const group = this.shown[index]?.group;
            return !!group && group !== this.shown[index - 1]?.group;
        },

        chosen(option: Option): boolean {
            return !this.multi && option.value === this.value;
        },

        removeLabel(tag: string): string {
            return this.$root.dataset.remove!.replace(':name', tag);
        },

        /** The stored value, as the form has it now. */
        read(value: string | null) {
            const next = value ?? '';
            if (next === this.value) return;
            const first = this.value === '' && this.$refs.input.value !== '';
            this.value = settled = next;
            if (first) printed = { value: next, label: this.$refs.input.value };
            // The label printed by the server stands until the reader changes it.
            if (!this.multi && !first) this.$refs.input.value = this.labelOf(next);
        },

        labelOf(value: string): string {
            const known = options?.find(option => option.value === value) ?? (printed?.value === value ? printed : null);
            return known?.label ?? value;
        },

        write(value: string) {
            this.value = value;
            this.$wire.$set(this.$root.dataset.field!, value, false);
        },

        /** Tells the form that the reader chose another country or city. */
        settle() {
            if (!['country_code', 'city'].includes(this.field) || this.value === settled) return;
            settled = this.value;
            this.$dispatch('place-chosen', {});
        },

        /** A time zone that the form found for the place. */
        fill({ value, label }: Option) {
            this.write(value);
            this.$refs.input.value = label;
        },

        async load() {
            const url = new URL(this.$root.dataset.url!, window.location.href);
            if (this.field === 'city') url.searchParams.set('country', this.$wire.details.country_code ?? '');
            if (loaded === url.href) return;
            loaded = url.href;
            let list: Option[] | null = null;
            try {
                list = await getJson<Option[]>(url);
            } catch {
                // Asked for again the next time the list is opened.
            }
            // A list of the country chosen before must not replace the newer one.
            if (loaded !== url.href) return;
            options = list;
            if (!list) loaded = '';
            this.revision++;
            this.reveal();
            // A choice typed before the list arrived is ready for Enter.
            if (this.open && this.query.trim() && !this.free && !this.multi && this.shown.length) this.active = 0;
        },

        /** A list opened low in the window is scrolled into view. */
        reveal() {
            this.$nextTick(() => {
                if (this.open) this.$refs.list.scrollIntoView({ block: 'nearest' });
            });
        },

        show() {
            if (this.open) return;
            this.open = true;
            this.query = '';
            this.active = -1;
            // Typing replaces the chosen value instead of being added to it.
            if (!this.multi) {
                this.$refs.input.select();
                this.fresh = true;
            }
            void this.load();
            this.reveal();
        },

        /** The mouse button released after focusing must not drop the selection. */
        keepSelection(event: MouseEvent) {
            if (this.fresh) event.preventDefault();
            this.fresh = false;
        },

        hide() {
            this.open = false;
            this.active = -1;
            // A field without free text never keeps a half typed query.
            if (!this.multi && !this.free) this.$refs.input.value = this.value ? (options ? this.labelOf(this.value) : this.$refs.input.value) : '';
            this.settle();
        },

        typed() {
            this.open = true;
            this.query = this.$refs.input.value;
            void this.load();
            if (this.multi && /[,\n;]/.test(this.query)) return this.add(this.query);
            this.active = this.query.trim() && !this.free && this.shown.length ? 0 : -1;
            // Free text is the value as it is typed, so that saving never loses it.
            if (this.free && !this.multi) this.write(this.query.trim());
        },

        pick(option: Option) {
            if (this.multi) return this.add(option.value);
            this.write(option.value);
            this.$refs.input.value = option.value === '' ? '' : option.label;
            this.hide();
        },

        add(text: string) {
            const entries = this.entries();
            const added = words(text).filter((word) => {
                const emoji = this.emoji(word);
                if (emoji !== '🏷️' && entries.has(emoji)) return false;
                entries.add(emoji);
                return true;
            });
            this.write(words(`${this.value},${added.join(',')}`).join(', '));
            this.$refs.input.value = this.query = '';
            this.active = -1;
        },

        remove(tag: string) {
            this.write(this.tags.filter(other => other !== tag).join(', '));
            this.$refs.input.focus();
        },

        clear() {
            this.write('');
            this.$refs.input.value = this.query = '';
            this.settle();
            this.$refs.input.focus();
        },

        paste(event: ClipboardEvent) {
            const text = event.clipboardData?.getData('text') ?? '';
            if (!this.multi || !/[,\n;]/.test(text)) return;
            event.preventDefault();
            this.add(this.$refs.input.value + text);
        },

        key(event: KeyboardEvent) {
            if (event.isComposing) return;
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (!this.open) return this.show();
                const count = this.shown.length;
                if (!count) return;
                const step = event.key === 'ArrowDown' ? 1 : -1;
                this.active = this.active < 0 && step < 0 ? count - 1 : (this.active + step + count) % count;
                this.$nextTick(() => document.getElementById(this.optionId(this.active))?.scrollIntoView({ block: 'nearest' }));
            } else if (event.key === 'Enter') {
                // Enter chooses here, it does not send the form.
                const active = this.open ? this.shown[this.active] : undefined;
                if (active) {
                    event.preventDefault();
                    this.pick(active);
                } else if (this.multi && this.$refs.input.value.trim()) {
                    event.preventDefault();
                    this.add(this.$refs.input.value);
                } else if (this.open) {
                    event.preventDefault();
                    this.hide();
                }
            } else if (event.key === 'Escape' && this.open) {
                // Only the list closes, not the dialog around it.
                event.preventDefault();
                event.stopPropagation();
                this.hide();
            } else if (event.key === 'Backspace' && this.multi && this.$refs.input.value === '') {
                this.write(this.tags.slice(0, -1).join(', '));
            }
        },

        leave(event: FocusEvent) {
            // Also on the way to the clear button: the text of the field is complete.
            this.settle();
            if (event.relatedTarget instanceof Node && this.$root.contains(event.relatedTarget)) return;
            if (this.multi && this.$refs.input.value.trim()) this.add(this.$refs.input.value);
            this.hide();
        },
    });
}
