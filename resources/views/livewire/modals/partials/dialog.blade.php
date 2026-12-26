{{-- Shared Alpine state for the modal and both drawers. Each host supplies its own event and property names. --}}
show: false,
activeId: false,
titleId: null,
opener: null,
returnFocus: {},
focusable: 'a[href], button:not([disabled]), input:not([type=hidden]):not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])',
focusObserver: null,
generation: 0,
closeOnEscape: false,
closeOnEscapeIsForceful: false,
closeOnClickAway: false,

get entries() {
    return this.$wire.get(this.entriesProperty);
},
get componentHistory() {
    const ids = Object.keys(this.entries).filter(id => !this.entries[id].retained);
    return ids.slice(0, Math.max(0, ids.indexOf(this.activeId)));
},
init() {
    const id = this.$wire.get(this.activeProperty);
    if (id) this.activate(id);

    // Direct destroy/reset calls may arrive without a close event.
    this.$watch('$wire.' + this.activeProperty, id => {
        if (!this.show) return;
        if (!id) {
            this.hide();
        } else if (!this.entries[this.activeId] || this.entries[this.activeId].retained) {
            this.activate(id, true);
        }
    });
},
destroy() {
    this.cancelPending();
},
cancelPending() {
    this.generation++;
    this.focusObserver?.disconnect();
    this.focusObserver = null;
    this.stopTransition?.();
    this.stopSaving?.();
},
onOpen(event) {
    if (event.target !== window && event.target !== this.$wire.$el) return;
    const id = event.detail?.id;
    if (id && id === this.$wire.get(this.activeProperty)) this.activate(id);
},
onClose(event) {
    const data = event.detail ?? {};
    if (!data.force && event.target !== window && this.$el.contains(event.target)
        && !this.$refs[this.activeId]?.contains(event.target)) return;

    const source = event.target.closest?.('[data-wc-widget]');
    if (this.entriesProperty === 'drawerComponents') {
        const widget = this.$el.closest('[data-wc-widget]');
        const owner = data.widgetId ?? event.target.closest?.('[data-wc-widget-owner]')?.dataset?.wcWidgetOwner;
        if (source && source !== widget) return;
        if (owner && owner !== widget?.getAttribute('wire:id')) return;
        if (data.panel && this.$wire.panel && this.$wire.panel !== data.panel) return;
    } else if (source && source.getAttribute('wire:id') !== this.entries[this.activeId]?.modalAttributes?.widgetId) {
        // A drawer losing access also sends a force-close to the shared page modal.
        return;
    }
    this.closeDialog(data.force, data.skipPreviousModals, data.destroySkipped);
},
closingModal(eventName) {
    const entry = this.entries[this.activeId];
    if (!this.show || !entry) return false;

    const params = { id: this.activeId, closing: true };
    const child = this.$refs[this.activeId]?.firstElementChild?.getAttribute('wire:id');
    if (child) Livewire.find(child)?.$dispatchSelf(eventName, params);
    return params.closing;
},
closeOnEscapeKey() {
    if (this.closeOnEscape && this.closingModal('closingModalOnEscape')) {
        this.closeDialog(this.closeOnEscapeIsForceful === true);
    }
},
closeOnBackdrop() {
    if (this.closeOnClickAway && this.closingModal('closingModalOnClickAway')) {
        this.closeDialog(true);
    }
},
closeDialog(force = false, skipPreviousModals = 0, destroySkipped = false) {
    const id = this.activeId;
    const entry = this.entries[id];
    if (!this.show || !entry) return;

    if (entry.modalAttributes.dispatchCloseEvent === true) {
        this.$wire.dispatch(this.closedEvent, { name: entry.name });
    }

    const skip = Number.isSafeInteger(skipPreviousModals) ? Math.max(0, skipPreviousModals) : 0;
    const previous = force ? null : this.componentHistory.at(-1 - skip) ?? null;
    // Reveal a previous child only after the server has rechecked its viewer.
    if (!previous) this.hide();
    // One id-checked operation replaces a destroy followed by a delayed reset.
    this.$wire.returnToDialog(id, previous, destroySkipped === true);
},
activate(id, back = false) {
    const entry = this.entries[id];
    if (!entry || entry.retained) return;

    const from = this.activeId;
    this.cancelPending();
    if (!this.show) {
        this.opener = this.findOpener?.() ?? document.activeElement;
    } else if (!back && from !== id && this.$refs[from]?.contains(document.activeElement)) {
        this.returnFocus[from] = document.activeElement;
    }

    this.show = true;
    this.activeId = id;
    this.titleId = null;
    for (const key of Object.keys(this.returnFocus)) {
        if (!this.entries[key] || this.entries[key].retained) delete this.returnFocus[key];
    }

    const attributes = entry.modalAttributes;
    this.closeOnEscape = attributes.closeOnEscape ?? false;
    this.closeOnEscapeIsForceful = attributes.closeOnEscapeIsForceful ?? false;
    this.closeOnClickAway = attributes.closeOnClickAway ?? false;
    this.transition?.(from, id, back, entry);
    this.focusComponent(id, back ? null : attributes.focusSetting);
},
focusComponent(id, setting = null) {
    const generation = this.generation;
    const focus = () => {
        if (generation !== this.generation || this.activeId !== id) return;
        const root = this.$refs[id];
        if (!root?.isConnected) return;

        // x-show can keep the incoming page hidden for another frame.
        // Wait for layout before deciding whether the previous control is visible.
        if (root.offsetWidth === 0 && root.offsetHeight === 0) {
            if (!this.focusObserver) {
                this.focusObserver = new ResizeObserver(focus);
                this.focusObserver.observe(root);
            }
            return;
        }

        this.focusObserver?.disconnect();
        this.focusObserver = null;
        this.titleId = root.querySelector('[data-wc-dialog-title]')?.id ?? null;

        const row = setting && [...root.querySelectorAll('[data-wc-setting]')]
            .find(item => item.dataset.wcSetting === setting);
        if (row) {
            row.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            (row.querySelector(this.focusable) ?? row).focus({ preventScroll: true });
            return;
        }

        const previous = this.returnFocus[id];
        const target = previous?.getClientRects().length ? previous : (root.querySelector('[autofocus]') ?? root.querySelector(this.focusable));
        (target ?? this.$el).focus({ preventScroll: true });
    };
    this.$nextTick(focus);
},
hide() {
    this.cancelPending();
    this.show = false;
    this.activeId = false;
    this.titleId = null;
    this.returnFocus = {};
    const opener = this.opener;
    this.opener = null;
    const generation = this.generation;
    this.$nextTick(() => {
        if (generation !== this.generation || !this.$el.isConnected) return;
        const target = opener?.getClientRects().length ? opener : this.fallbackOpener?.();
        target?.focus({ preventScroll: true });
    });
},
