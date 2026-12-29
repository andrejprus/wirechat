import { focusInPlace, containingWidget, wireComponent, MENU_ANCHOR } from './dom';
import { component, type Stop } from './alpine';
import { focusButton, scopeChat } from './actions';
import { holdRemovedPanes } from './fade';
import { addLayer } from './layers';

interface Entry {
    name: string;
    retained?: boolean;
    viewer?: string;
    arguments?: { widget?: boolean | number | string; panel?: string };
    modalAttributes: {
        widgetId?: string;
        dispatchCloseEvent?: boolean;
        closeOnEscape?: boolean;
        closeOnEscapeIsForceful?: boolean;
        closeOnClickAway?: boolean;
        focusSetting?: string;
        settingsWindow?: boolean;
        withList?: boolean;
    };
}

/** A little longer than the fade of the stylesheet, which starts once the page is on show. */
const FADE_TIME = 240;

interface CloseOptions {
    force?: boolean;
    widgetId?: string;
    panel?: string;
    skipPreviousModals?: number;
    destroySkipped?: boolean;
    /** Leaves the whole window, unless a form in it would lose its unsaved input. */
    toList?: boolean;
}

interface Dialog {
    $el: HTMLElement;
    panel?: string;
    get(key: 'components' | 'drawerComponents'): Record<string, Entry>;
    get(key: 'activeComponent' | 'activeDrawerComponent'): string | null;
    dispatch(name: string, detail: object): void;
    destroyWirechatModal(id: string): Promise<void>;
    returnToDialog(id: string, previous: string | null, destroySkipped: boolean): Promise<void>;
}

export const WirechatModal = () => dialog('wireChatModalClosed');
export const ChatDrawer = () => dialog('chatDrawerClosed');
export const ChatListDrawer = () => dialog('chatsDrawerClosed');

function dialog(closedEvent: 'wireChatModalClosed' | 'chatDrawerClosed' | 'chatsDrawerClosed') {
    const drawer = closedEvent !== 'wireChatModalClosed';
    const settings = closedEvent === 'chatsDrawerClosed';
    const entriesProperty = drawer ? 'drawerComponents' : 'components';
    const activeProperty = drawer ? 'activeDrawerComponent' : 'activeComponent';
    // Transitions and focus restoration are local to this stack. The templates
    // only need to observe which panes to show and which control has focus.
    let revision = 0;
    let transitionTimer: number | undefined;
    let opener: HTMLElement | null = null;
    let returnFocus: Record<string, HTMLElement> = {};
    let focusObserver: ResizeObserver | undefined;
    let stopSaving: Stop | undefined;
    // A section selected from the side list returns there on Back.
    let fromList: Record<string, boolean> = {};
    let choseFromList = false;
    let defaultRequest = '';
    let stopRedirect: Stop | undefined;
    let redirecting: Element | undefined;
    let stopWidth: Stop | undefined;
    // One per child on the way to the one shown, for the phone's Back.
    const layers = new Map<string, Stop>();
    let stopGhosts: Stop | undefined;

    function stopWatchingFocus() {
        focusObserver?.disconnect();
        focusObserver = undefined;
    }

    function dropLayers(after?: string) {
        let drop = after === undefined;
        for (const [id, release] of layers) {
            if (drop) {
                release();
                layers.delete(id);
            }
            drop ||= id === after;
        }
    }

    return component<Dialog>()({
        entriesProperty,
        activeProperty,
        closedEvent,
        scopeChat,
        get activeModalComponent(): string {
            return this.activeId;
        },
        show: false,
        activeId: '',
        titleId: null as string | null,
        focusable: 'a[href], button:not([disabled]), input:not([type=hidden]):not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])',
        closeOnEscape: false,
        closeOnEscapeIsForceful: false,
        closeOnClickAway: false,

        get entries(): Record<string, Entry> {
            return this.$wire.get(entriesProperty);
        },
        get componentHistory(): string[] {
            const ids = Object.keys(this.entries).filter(id => !this.entries[id]?.retained);
            return ids.slice(0, Math.max(0, ids.indexOf(this.activeId)));
        },
        init() {
            if (settings) this.watchWidth();
            stopGhosts = holdRemovedPanes(this.$el, FADE_TIME);
            const id = this.$wire.get(activeProperty);
            if (id) this.activate(id);

            // Direct destroy/reset calls may arrive without a close event.
            this.$watch('$wire.' + activeProperty, id => {
                if (!this.show) return;
                if (!id) {
                    this.hide();
                } else if (!this.entries[this.activeId] || this.entries[this.activeId]?.retained) {
                    this.activate(id, true);
                }
            });
        },
        destroy() {
            stopWidth?.();
            stopGhosts?.();
            this.cancelPending();
            dropLayers();
        },
        cancelPending() {
            revision++;
            stopRedirect?.();
            stopRedirect = undefined;
            redirecting = undefined;
            stopWatchingFocus();
            this.stopTransition();
            stopSaving?.();
        },
        onOpen(event: CustomEvent<{ id?: string }>) {
            if (event.target !== window && event.target !== this.$wire.$el) return;
            const id = event.detail?.id;
            if (!id || id !== this.$wire.get(activeProperty)) return;
            // The window was closed while its first section was on the way.
            if (!this.show && defaultRequest && this.entries[id]?.name === defaultRequest) {
                defaultRequest = '';
                this.$wire.returnToDialog(id, null, true);
                return;
            }
            this.activate(id);
        },
        onPanelDenied(event: CustomEvent<{ panel: string; viewer: string; signedOut?: boolean }>) {
            const { panel, viewer, signedOut } = event.detail ?? {};
            if (drawer || !panel || !viewer) return;

            // The page modal is shared. A mounted child resolves the default
            // panel and provider aliases to the same id used by the widget.
            for (const [id, entry] of Object.entries(this.entries)) {
                if (entry.viewer !== viewer) continue;
                const child = this.$refs[id]?.firstElementChild;
                const owner = wireComponent(child)?.panel;
                if ((owner ?? entry.arguments?.panel) !== panel) continue;

                if (this.activeId === id) this.hide();
                child?.remove();
                // Only a valid session can reconcile the remaining stack.
                if (!signedOut) void this.$wire.destroyWirechatModal(id);
            }
        },
        onClose(event: CustomEvent<CloseOptions>) {
            const data = event.detail ?? {};
            const target = event.target instanceof Element ? event.target : null;
            if (!data.force && target && this.$el.contains(target)
                && !this.$refs[this.activeId]?.contains(target)) return;

            const source = containingWidget(target);
            if (drawer) {
                const widget = containingWidget(this.$el);
                const owner = data.widgetId ?? target?.closest<HTMLElement>('[data-wc-widget-owner]')?.dataset.wcWidgetOwner;
                if (source && source !== widget) return;
                if (owner && owner !== widget?.getAttribute('wire:id')) return;
                if (data.panel && this.$wire.panel && this.$wire.panel !== data.panel) return;
            } else if (source && source.getAttribute('wire:id') !== this.entries[this.activeId]?.modalAttributes?.widgetId) {
                // A drawer losing access also sends a force-close to the shared page modal.
                return;
            }
            // A Back button names nothing; a child that closes itself, after saving say, names how.
            const back = data.force === undefined && data.skipPreviousModals === undefined && !data.toList;
            const force = data.toList ? !this.holdsDraft() : data.force;
            this.closeDialog(force, data.skipPreviousModals, data.destroySkipped, target, back);
        },
        closingModal(eventName: string) {
            const entry = this.entries[this.activeId];
            if (!this.show || !entry) return false;

            const params = { id: this.activeId, closing: true };
            wireComponent(this.$refs[this.activeId]?.firstElementChild)?.$dispatchSelf(eventName, params);
            return params.closing;
        },
        /** A form with unsaved input, on show or behind another section, is not lost by accident. */
        holdsDraft(): boolean {
            return Boolean(this.$el.querySelector?.('[data-wc-unsaved]'));
        },
        /** A refused close says why: the form with the unsaved input comes on show. */
        showDraft() {
            const draft = this.$el.querySelector<HTMLElement>('[data-wc-unsaved]');
            if (!draft) return;
            const id = Object.keys(this.entries).find(key => this.$refs[key]?.contains(draft));
            if (id && id !== this.activeId) {
                this.$el.querySelector<HTMLElement>('[data-wc-opens="' + this.entries[id]?.name + '"]')?.click();
                return;
            }
            draft.querySelector<HTMLElement>('[data-wc-discard]')?.focus();
        },
        closeOnEscapeKey() {
            if (this.closeOnEscape && this.holdsDraft()) this.showDraft();
            else if (this.closeOnEscape && this.closingModal('closingModalOnEscape')) {
                this.closeDialog(this.closeOnEscapeIsForceful === true, 0, false, null, true);
            }
        },
        focusSettingsButton(event: MouseEvent) {
            // The section asked for next was chosen in the list, wherever the focus has gone by then.
            const index = settings ? this.settingsIndex() : null;
            choseFromList = Boolean(index && this.$refs[index]?.contains(event.target as Node));
            focusButton(event, '.wc-settings-page button');
        },
        closeOnBackdrop() {
            if (this.closeOnClickAway && this.holdsDraft()) this.showDraft();
            else if (this.closeOnClickAway && this.closingModal('closingModalOnClickAway')) {
                this.closeDialog(true);
            }
        },
        closeDialog(force = false, skipPreviousModals = 0, destroySkipped = false, source?: Element | null, back = false) {
            const id = this.activeId;
            const entry = this.entries[id];
            if (!this.show || !entry) return;
            // Back would drop the pages above the one it returns to, unsaved input with them.
            if (back && !force && this.holdsDraft()) {
                this.showDraft();
                return;
            }

            if (entry.modalAttributes.dispatchCloseEvent === true) {
                this.$wire.dispatch(closedEvent, { name: entry.name });
            }

            // Livewire can dispatch a close and redirect in the same response.
            // A second POST from the departing page would be aborted.
            if (source && source === redirecting) {
                this.hide();
                return;
            }

            let skip = Number.isSafeInteger(skipPreviousModals) ? Math.max(0, skipPreviousModals) : 0;
            if (drawer && !force && fromList[id] && this.settingsIndex()) {
                skip = Math.max(0, this.componentHistory.length - 1);
                destroySkipped = true;
            }
            // The list is where the window starts: nothing lies behind it.
            const root = force || (drawer && id === this.settingsIndex());
            let previous = root ? null : this.componentHistory.at(-1 - skip) ?? null;
            // Beside its section the list is already in view, so Back from there leaves the window.
            // Alone on a narrow screen, a section leads back to the list. A section asked for
            // from outside the settings closes the window when it closes itself, after saving say.
            const done = !back && entry.modalAttributes.withList === true && previous === this.settingsIndex();
            if (done || (back && previous && previous === this.settingsList() && this.$refs[previous]?.offsetWidth !== 0)) {
                previous = null;
                destroySkipped = true;
            }
            // Reveal a previous child only after the server has rechecked its viewer.
            if (!previous) this.hide();
            // One id-checked operation replaces a destroy followed by a delayed reset.
            this.$wire.returnToDialog(id, previous, destroySkipped === true);
        },
        activate(id: string, back = false) {
            const entry = this.entries[id];
            if (!entry || entry.retained) return;

            const from = this.activeId;
            const list = drawer ? this.settingsList() : null;
            const automatic = !back && list !== null && id !== list && entry.name === defaultRequest;
            const index = drawer ? this.settingsIndex() : null;
            if (!back && index && id !== index) {
                fromList[id] = automatic || choseFromList || Boolean(list && this.$refs[list]?.contains(document.activeElement));
                choseFromList = false;
            }
            if (!this.show || id !== list) defaultRequest = '';
            this.cancelPending();
            if (!this.show) {
                opener = this.findOpener();
            } else if (!back && from !== id) {
                // The control used may be on the page before, or in the list beside it.
                const used = [from, list].find(key => key && key !== id && this.$refs[key]?.contains(document.activeElement));
                if (used) returnFocus[used] = document.activeElement as HTMLElement;
            }

            this.show = true;
            this.activeId = id;
            // The section opened by itself leaves the focus and the window's title where they are.
            if (!automatic) this.titleId = null;
            for (const key of Object.keys(returnFocus)) {
                if (!this.entries[key] || this.entries[key].retained) delete returnFocus[key];
            }

            const attributes = entry.modalAttributes;
            this.closeOnEscape = attributes.closeOnEscape ?? false;
            this.closeOnEscapeIsForceful = attributes.closeOnEscapeIsForceful ?? false;
            this.closeOnClickAway = attributes.closeOnClickAway ?? false;
            this.transition(from, id, entry);
            if (settings) this.currentSection = this.sectionName(id);
            if (layers.has(id)) {
                dropLayers(id);
            } else if (!entry.modalAttributes.widgetId && ![true, 1, '1'].includes(entry.arguments?.widget ?? false)) {
                const cover = () => layers.set(id, addLayer(this.$el, () => {
                    layers.delete(id);
                    if (this.activeId !== id) return;
                    // Back is one step, also where Escape closes the whole stack.
                    if (this.holdsDraft()) {
                        cover();
                        this.showDraft();
                    } else if (this.closingModal('closingModalOnEscape')) this.closeDialog(false, 0, false, null, true);
                    // A child that refuses to close keeps its entry, or the next Back would leave the page.
                    else cover();
                }, this.settingsWindow));
                cover();
            }
            this.watchRedirect(id);
            if (!automatic) this.focusComponent(id, back ? null : attributes.focusSetting);
        },
        watchRedirect(id: string) {
            const generation = revision;
            this.$nextTick(() => {
                if (generation !== revision) return;
                const child = wireComponent(this.$refs[id]?.firstElementChild);
                if (!child) return;

                stopRedirect = child.interceptMessage(({ onSuccess, onFinish }) => {
                    onSuccess(({ payload }) => {
                        if (!payload.effects.redirect || generation !== revision) return;
                        redirecting = child.$el;
                        onFinish(() => {
                            if (generation === revision) redirecting = undefined;
                        });
                    });
                });
            });
        },
        focusComponent(id: string, setting?: string | null) {
            const generation = revision;
            const focus = () => {
                if (generation !== revision || this.activeId !== id) return;
                const root = this.$refs[id];
                if (!root?.isConnected) return;

                // x-show can keep the incoming page hidden for another frame.
                // Wait for layout before deciding whether the previous control is visible.
                if (root.offsetWidth === 0 && root.offsetHeight === 0) {
                    if (!focusObserver) {
                        focusObserver = new ResizeObserver(focus);
                        focusObserver.observe(root);
                    }
                    return;
                }

                stopWatchingFocus();
                this.titleId = root.querySelector('[data-wc-dialog-title]')?.id ?? null;

                const row = setting && [...root.querySelectorAll<HTMLElement>('[data-wc-setting]')]
                    .find(item => item.dataset.wcSetting === setting);
                if (row) {
                    // A window with collapsed rows opens the one that was asked for.
                    row.dispatchEvent(new CustomEvent('wc-setting-focus', { bubbles: true }));
                    row.scrollIntoView({ block: 'nearest', inline: 'nearest' });
                    focusInPlace(row.querySelector<HTMLElement>(this.focusable) ?? row);
                    return;
                }

                const previous = returnFocus[id];
                const target = previous?.getClientRects().length ? previous : (root.querySelector<HTMLElement>('[autofocus]') ?? root.querySelector<HTMLElement>(this.focusable));
                // A control that is not rendered, such as the list's close button, cannot take the focus.
                focusInPlace(target && target.getClientRects?.().length !== 0 ? target : this.$el);
                if (settings) this.openDefaultSection(id);
            };
            this.$nextTick(focus);
        },
        hide() {
            const shown = this.activeId;
            const list = settings ? this.settingsList() : null;
            // A list in view beside the section leaves with the window, not ahead of it.
            const beside = list && this.$refs[list]?.offsetWidth ? list : '';
            this.cancelPending();
            dropLayers();
            this.show = false;
            this.activeId = '';
            // The page stays in its window while that fades out.
            this.previousDrawerComponent = shown;
            this.closingList = beside;
            transitionTimer = setTimeout(() => this.stopTransition(), FADE_TIME);
            this.titleId = null;
            returnFocus = {};
            fromList = {};
            choseFromList = false;
            this.currentSection = '';
            const previousOpener = opener;
            opener = null;
            const generation = revision;
            this.$nextTick(() => {
                if (generation !== revision || !this.$el.isConnected) return;
                // A phone hides the list's pane while the window fades: its button has a box but takes no focus.
                const usable = previousOpener?.getClientRects().length
                    && previousOpener.checkVisibility?.({ visibilityProperty: true, checkVisibilityCSS: true }) !== false;
                const target = usable ? previousOpener : this.fallbackOpener();
                focusInPlace(target);
            });
        },

        // Drawer navigation and transitions.
        showActiveComponent: true,
        previousDrawerComponent: '',
        closingList: '',
        transitioningDrawerComponent: false,

        get activeDrawerComponent(): string {
            return this.activeId;
        },
        wrapTab(event: KeyboardEvent) {
            if (this.modalWindow) return; // The full-page dialog has an Alpine focus trap.
            const items = [...this.$el.querySelectorAll<HTMLElement>(this.focusable)]
                .filter(item => !item.closest('[inert]') && item.getClientRects().length > 0);
            if (!items.length) return;

            const edge = event.shiftKey ? items[0] : items[items.length - 1];
            if (document.activeElement === edge || document.activeElement === this.$el) {
                event.preventDefault();
                items[event.shiftKey ? items.length - 1 : 0]?.focus();
            }
        },
        stopTransition() {
            clearTimeout(transitionTimer);
            this.previousDrawerComponent = '';
            this.closingList = '';
            this.transitioningDrawerComponent = false;
        },
        /** The incoming page fades in over the outgoing one, which stays until then. */
        transition(from: string, id: string, entry: Entry) {
            this.configureWindow(entry);
            if (!from || from === id) return;

            this.previousDrawerComponent = from;
            this.transitioningDrawerComponent = true;
            transitionTimer = setTimeout(() => this.stopTransition(), FADE_TIME);
        },
        shouldShowDrawerComponent(id: string) {
            return [this.activeDrawerComponent, this.previousDrawerComponent, this.closingList].includes(id);
        },
        /** Beside the chosen section, the list of a wide settings window stays usable. */
        drawerComponentIsInert(id: string): boolean {
            return this.activeDrawerComponent !== id && this.settingsList() !== id;
        },
        /** The section list, while it is shown beside the chosen section. */
        settingsList(): string | null {
            return this.wide ? this.settingsIndex() : null;
        },
        settingsIndex(): string | null {
            if (!this.settingsWindow) return null;
            // Not always the first entry: a window reopened while a section was on its
            // way finds the list behind that section.
            return Object.keys(this.entries).find(key => this.$refs[key]?.querySelector('[data-wc-settings-index]')) ?? null;
        },
        /** Whether the window has room for the list and a section side by side. */
        wide: false,
        /** The component of the section on show, which marks its row in the list. */
        currentSection: '',
        watchWidth() {
            if (!window.ResizeObserver) return;
            // The window is as wide as the page, or as the widget that holds it.
            const frame = containingWidget(this.$el) ?? document.documentElement;
            const measure = () => frame.clientWidth >= 48 * parseFloat(getComputedStyle(document.documentElement).fontSize);
            const observer = new ResizeObserver(() => {
                const wide = measure();
                if (wide === this.wide) return;
                this.wide = wide;
                this.openDefaultSection(this.activeId);
            });
            this.wide = measure();
            observer.observe(frame);
            stopWidth = () => observer.disconnect();
        },
        /** Beside the list, a section is always on show: at first the first one. */
        openDefaultSection(id: string) {
            if (!this.show || this.activeId !== id || this.settingsList() !== id || defaultRequest) return;
            const row = this.$refs[id]?.querySelector<HTMLElement>('[data-wc-settings-default]');
            if (!row?.dataset.wcOpens) return;
            defaultRequest = row.dataset.wcOpens;
            row.click();
        },
        sectionName(id: string): string {
            if (!this.settingsIndex()) return '';
            // A page opened from inside a section keeps that section marked.
            const path = [...this.componentHistory, id];
            const section = path.reverse().find(key => fromList[key]) ?? path[1];
            return section ? this.entries[section]?.name ?? '' : '';
        },
        /** Published drawer views bind this. */
        drawerComponentTransitionClasses(id: string) {
            return this.shouldShowDrawerComponent(id) ? 'opacity-100' : 'opacity-0';
        },

        // Each host can hold a window over the whole screen: the settings and whatever is like them.
        settingsWindow: false,
        /** In a widget the window covers the widget only, and leaves the host page usable. */
        get modalWindow(): boolean {
            return this.show && this.settingsWindow && !containingWidget(this.$wire.$el);
        },
        configureWindow(entry: Entry) {
            // What a window of the shared dialog opens stays in that window, not in a small box.
            const stack = drawer ? [] : this.componentHistory.map(key => this.entries[key]);
            this.settingsWindow = [...stack, entry].some(item => item?.modalAttributes.settingsWindow === true);
        },
        findOpener() {
            const active = document.activeElement as HTMLElement | null;
            if (!settings) return active;
            const trigger = active?.closest(MENU_ANCHOR)?.querySelector<HTMLElement>('[aria-expanded]');
            return trigger ?? (active === document.body
                ? this.$wire.$el.parentElement?.querySelector<HTMLElement>('header button[aria-expanded]') ?? active
                : active);
        },
        fallbackOpener() {
            if (!settings) return null;
            const host = containingWidget(this.$el) ?? document;
            return host.querySelector<HTMLElement>('[dusk="return_to_home_button_dispatch"], #chatReturn');
        },
        holdFocusWhileSaving(event: FocusEvent) {
            // Livewire temporarily disables the button, which drops keyboard focus to the body.
            const control = event.target;
            if (!(control instanceof HTMLButtonElement || control instanceof HTMLInputElement || control instanceof HTMLSelectElement)
                || !control.disabled || event.relatedTarget) return;
            const row = control.closest<HTMLElement>('[data-wc-setting], [data-wc-settings-form]');
            if (!row) return;

            stopSaving?.();
            focusInPlace(row);
            const ready = new MutationObserver(() => {
                if (control.disabled) return;
                stop();
                if (document.activeElement === row) {
                    focusInPlace(row.querySelector<HTMLElement>('[aria-invalid="true"]') ?? control);
                }
            });
            const stop = () => {
                ready.disconnect();
                row.removeEventListener('blur', stop);
                stopSaving = undefined;
            };
            stopSaving = stop;
            ready.observe(control, { attributes: true, attributeFilter: ['disabled'] });
            row.addEventListener('blur', stop, { once: true });
        },
    });
}
