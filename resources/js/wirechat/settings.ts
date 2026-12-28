import { component, type Stop } from './alpine';

interface PrivacyWire {
    interceptMessage(callback: (hooks: {
        message: { actions: Iterable<{ name: string }> };
        onSuccess(handler: (response: {
            payload: { effects: { dispatches?: { name: string }[] } };
            onMorphed(handler: Stop): void;
        }) => void): void;
        onError(handler: (error: { response: Response; preventDefault: Stop }) => void): void;
        onFailure(handler: Stop): void;
    }) => void): Stop;
}

const privacyWrites = /^(toggle(GroupsCanAddMe|ReadReceipts)|set(LastSeenVisibility|PrivacyAudience)|(add|remove)(LastSeen|Privacy)Exception)$/;

/** The rows, panels and person searches of "Security & Privacy". Only what is open lives here. */
export function wirechatPrivacy() {
    return component<PrivacyWire>()({
        opened: '',
        picking: '',
        notice: '' as '' | 'saved' | 'failed',
        removal: null as { screen: string; index: number } | null,
        noticeTimer: undefined as number | undefined,
        stopWatching: undefined as Stop | undefined,
        init() {
            this.stopWatching = this.$wire.interceptMessage(({ message, onSuccess, onError, onFailure }) => {
                const writes = [...message.actions].map(action => action.name).filter(name => privacyWrites.test(name));
                if (!writes.length) return;
                this.announce('');

                onSuccess(({ payload, onMorphed }) => {
                    // A busy database answers with a toast instead of saving.
                    const busy = payload.effects.dispatches?.some(event => event.name === 'wirechat-toast');
                    onMorphed(() => {
                        if (busy) return;
                        this.announce('saved');
                        this.restoreFocus(writes);
                    });
                });
                onError(({ response, preventDefault }) => {
                    // Lost access is handled for the whole panel.
                    if ([401, 403, 404, 419].includes(response.status)) return;
                    // A published earlier window has no notice: leave Livewire's own.
                    if (!this.$root.querySelector('[data-wc-notice]')) return;
                    preventDefault();
                    this.announce('failed');
                });
                onFailure(() => this.announce('failed'));
            });
        },
        destroy() {
            this.stopWatching?.();
            window.clearTimeout(this.noticeTimer);
        },
        announce(notice: '' | 'saved' | 'failed') {
            window.clearTimeout(this.noticeTimer);
            this.notice = notice;
            if (notice === 'saved') this.noticeTimer = window.setTimeout(() => { this.notice = ''; }, 2000);
        },
        isOpen(name: string) {
            return this.opened === name;
        },
        toggle(name: string) {
            this.opened = this.opened === name ? '' : name;
            this.picking = '';
            if (this.opened) this.keepInView(this.opened);
        },
        // A search result of the settings window leads to this row.
        reveal(event: Event) {
            const row = event.target instanceof HTMLElement ? event.target.closest<HTMLElement>('[data-wc-screen]') : null;
            if (!row?.dataset.wcScreen) return;
            this.opened = row.dataset.wcScreen;
            this.keepInView(this.opened);
        },
        // Closing the panel above moves the opened row, and its own panel may
        // start below the fold. Only the window scrolls, never the host page.
        keepInView(name: string) {
            this.$nextTick(() => requestAnimationFrame(() => {
                const row = this.$root.querySelector<HTMLElement>('[data-wc-screen="' + name + '"]');
                const body = row?.closest<HTMLElement>('.wc-settings-body');
                if (!row || !body) return;
                const top = row.getBoundingClientRect().top - body.getBoundingClientRect().top;
                const below = top + row.offsetHeight - body.clientHeight;
                if (top < 0) body.scrollTop += top;
                else if (below > 0) body.scrollTop += Math.min(top, below);
            }));
        },
        openPicker(name: string) {
            this.picking = name;
            const picker = this.$root.querySelector<HTMLElement>('[data-wc-picker="' + name + '"]');
            if (picker) this.focusPicker(picker);
        },
        focusPicker(picker: HTMLElement) {
            if (picker.dataset.wcPicker !== this.picking) return;
            this.$nextTick(() => requestAnimationFrame(() => {
                picker.querySelector<HTMLElement>('[data-wc-people-search]')?.focus();
            }));
        },
        moveChoice(event: KeyboardEvent) {
            const group = event.currentTarget as HTMLElement;
            const radios = [...group.querySelectorAll<HTMLElement>('[role="radio"]')];
            const current = radios.indexOf(event.target as HTMLElement);
            if (current < 0) return;
            const forward = document.dir === 'rtl' ? 'ArrowLeft' : 'ArrowRight';
            const back = document.dir === 'rtl' ? 'ArrowRight' : 'ArrowLeft';
            let next: number;
            if (event.key === 'ArrowDown' || event.key === forward) next = (current + 1) % radios.length;
            else if (event.key === 'ArrowUp' || event.key === back) next = (current + radios.length - 1) % radios.length;
            else if (event.key === 'Home') next = 0;
            else if (event.key === 'End') next = radios.length - 1;
            else return;
            event.preventDefault();
            radios.forEach((radio, index) => radio.setAttribute('tabindex', index === next ? '0' : '-1'));
            radios[next]?.focus();
        },
        rememberRemoval(button: HTMLElement) {
            const row = button.closest<HTMLElement>('[data-wc-screen]');
            if (!row?.dataset.wcScreen) return;
            this.removal = { screen: row.dataset.wcScreen, index: [...row.querySelectorAll('[data-wc-remove]')].indexOf(button) };
        },
        // The control that was used is gone: go to its neighbour or back to "Add".
        restoreFocus(writes: string[]) {
            let target: string | null = null;
            let index = -1;
            if (writes.some(name => name.startsWith('add'))) {
                target = this.picking || this.opened;
                this.picking = '';
            } else if (writes.some(name => name.startsWith('remove')) && this.removal) {
                ({ screen: target, index } = this.removal);
                this.removal = null;
            }
            if (!target) return;
            requestAnimationFrame(() => {
                const row = this.$root.querySelector<HTMLElement>('[data-wc-screen="' + target + '"]');
                const others = index < 0 ? [] : [...row?.querySelectorAll<HTMLElement>('[data-wc-remove]') ?? []];
                (others[Math.min(index, others.length - 1)] ?? row?.querySelector<HTMLElement>('[data-wc-add]'))?.focus();
            });
        },
        // Escape closes the person search, then the panel, then the window.
        closeLayer(event: KeyboardEvent) {
            if (event.isComposing || !this.opened) return;
            event.stopPropagation();
            event.preventDefault();
            const row = this.$root.querySelector<HTMLElement>('[data-wc-screen="' + this.opened + '"]');
            if (this.picking === this.opened) {
                this.picking = '';
                row?.querySelector<HTMLElement>('[data-wc-add]')?.focus();
                return;
            }
            this.opened = '';
            row?.querySelector<HTMLElement>('[data-wc-disclosure]')?.focus();
        },
    });
}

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
    // The window around the list knows which section it shows.
    return component<unknown, { currentSection?: string }>()({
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
        isCurrentSection(name?: string) {
            return Boolean(name) && this.currentSection === name ? 'true' : false;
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
