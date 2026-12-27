import { component } from './alpine';

function normalize(value: string) {
    const language = document.documentElement.lang.split(/[-_]/)[0] || undefined;
    let text = value.trim();
    try {
        text = text.toLocaleLowerCase(language);
    } catch {
        // A custom host can supply a nonstandard language tag.
        text = text.toLowerCase();
    }
    return text.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
}

export function escapeSelect(event: KeyboardEvent) {
    // An open native picker can send the key from the focused option.
    const select = event.currentTarget;
    if (select instanceof HTMLSelectElement && CSS.supports('selector(:open)') && select.matches(':open')) {
        event.stopPropagation();
    }
}

export function wirechatSettings() {
    return component()({
        query: '',
        init() {
            this.$watch('query', () => {
                const body = this.$refs.settingsBody;
                if (body) body.scrollTop = 0;
            });
        },
        get term(): string {
            return normalize(this.query);
        },
        matches(item?: HTMLElement | null) {
            const text = item?.dataset.wcSearch;
            return text !== undefined && normalize(text).includes(this.term);
        },
        showSetting(item: HTMLElement | null, searchOnly: boolean) {
            return this.term ? this.matches(item) : !searchOnly;
        },
        get firstMatch(): HTMLElement | undefined {
            return [...this.$root.querySelectorAll<HTMLElement>('[data-wc-search]')].find(item => this.matches(item));
        },
        openMatch(event: KeyboardEvent) {
            if (event.isComposing || event.keyCode === 229) return;
            event.preventDefault();
            if (!this.term || event.repeat) return;
            const item = this.firstMatch;
            if (item?.tagName === 'BUTTON') item.click();
            else item?.querySelector('select')?.focus();
        },
        clearSearch() {
            this.query = '';
            this.$refs.search?.focus();
        },
        escapeSelect,
        escapeSearch(event: KeyboardEvent) {
            if (!this.query) return;
            event.stopPropagation();
            this.clearSearch();
        },
    });
}

export function wirechatPreferences() {
    return component()({
        expanded: false,
        mode: window.WirechatAppearance?.mode ?? 'system',
        get available() {
            return Boolean(window.WirechatAppearance);
        },
        toggleAppearance() {
            this.expanded = !this.expanded;
            if (this.expanded) this.$nextTick(() => this.$refs.modes?.scrollIntoView({ block: 'nearest' }));
        },
        closeAppearance(event: KeyboardEvent) {
            if (!this.expanded) return;
            this.expanded = false;
            this.$refs.appearance?.focus();
            event.stopPropagation();
        },
        setMode(value: string) {
            window.WirechatAppearance?.setMode(value);
        },
    });
}

export function wirechatRequestTabs() {
    return component<{ setActiveTab(tab: 'incoming' | 'outgoing'): Promise<void> }>()({
        selectTab(tab: 'incoming' | 'outgoing') {
            this.$refs[tab + 'Tab']?.focus();
            this.$wire.setActiveTab(tab);
        },
    });
}
