import { component } from './wirechat/alpine';

interface Option {
    value: string;
    label: string;
    note?: string;
    group?: string;
}

interface Wire {
    details: Record<string, string | null>;
    $set(name: string, value: string, live: boolean): void;
}

interface Refs {
    input: HTMLInputElement;
    list: HTMLElement;
}

const MANY = 100;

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

/** A combobox over a list that the server sends once, when it is first needed. */
export function appPicker() {
    let options: Option[] | null = null;
    let loaded = '';

    return component<Wire, { $refs: Refs }>()({
        value: '',
        query: '',
        open: false,
        active: -1,
        /** Raised when a list arrives, so that what is shown is filtered again. */
        revision: 0,

        get field(): string { return this.$root.dataset.field!.replace('details.', ''); },
        get free(): boolean { return this.$root.dataset.free === '1'; },
        get multi(): boolean { return this.$root.dataset.multi === '1'; },
        get tags(): string[] { return words(this.value); },
        get activeId(): string | null { return this.open && this.active >= 0 ? this.optionId(this.active) : null; },

        get placeholder(): string {
            const detect = this.$root.dataset.detect;
            if (detect) return `${detect} (${Intl.DateTimeFormat().resolvedOptions().timeZone})`;
            return this.multi && !this.tags.length ? (this.$refs.input?.dataset.hint ?? '') : '';
        },

        get shown(): Option[] {
            if (!this.open || !this.revision) return [];
            const query = folded(this.query.trim());
            const taken = this.multi ? new Set(this.tags.map(tag => tag.toLowerCase())) : null;
            const found: Option[] = [];
            const detect = this.$root.dataset.detect;
            if (detect && !query) found.push({ value: '', label: this.placeholder });
            for (const option of options ?? []) {
                if (taken?.has(option.value.toLowerCase())) continue;
                if (query && !folded(`${option.label} ${option.note ?? ''} ${option.value}`).includes(query)) continue;
                found.push(option);
                if (found.length >= MANY) break;
            }
            return found;
        },

        optionId(index: number): string {
            return `${this.$refs.list.id}-${index}`;
        },

        heading(index: number): boolean {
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
            this.value = next;
            // The label printed by the server stands until the reader changes it.
            if (!this.multi && !first) this.$refs.input.value = this.labelOf(next);
        },

        labelOf(value: string): string {
            return options?.find(option => option.value === value)?.label ?? value;
        },

        write(value: string) {
            this.value = value;
            this.$wire.$set(this.$root.dataset.field!, value, false);
        },

        async load() {
            const url = new URL(this.$root.dataset.url!, window.location.href);
            if (this.field === 'city') url.searchParams.set('country', this.$wire.details.country_code ?? '');
            if (loaded === url.href) return;
            loaded = url.href;
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error(String(response.status));
                options = await response.json() as Option[];
            } catch {
                options = null;
                loaded = '';
            }
            this.revision++;
            // A choice typed before the list arrived is ready for Enter.
            if (this.open && this.query.trim() && !this.free && !this.multi && this.shown.length) this.active = 0;
        },

        show() {
            if (this.open) return;
            this.open = true;
            this.query = '';
            this.active = -1;
            void this.load();
        },

        hide() {
            this.open = false;
            this.active = -1;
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
            this.write(words(`${this.value},${text}`).join(', '));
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
            if (event.relatedTarget instanceof Node && this.$root.contains(event.relatedTarget)) return;
            if (this.multi && this.$refs.input.value.trim()) this.add(this.$refs.input.value);
            else if (!this.multi && !this.free) this.$refs.input.value = this.value ? (options ? this.labelOf(this.value) : this.$refs.input.value) : '';
            this.hide();
        },
    });
}
