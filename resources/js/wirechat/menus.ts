import { focusInPlace } from './dom';
import { component, type Stop } from './alpine';
import { followLayer } from './layers';
import { positionMessageMenu } from './message-menu';
import { markMenuTarget } from './menu-target';
import { followViewport, roomBeside } from './place';

/** The arrow, Home and End keys move between the radios of a group. */
export function moveChoice(event: KeyboardEvent) {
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
}

export function wirechatDropdown() {
    let release: Stop | undefined;
    let layer: ReturnType<typeof followLayer> | undefined;
    let unfollow: Stop | undefined;
    let unbind: Stop | undefined;
    return component()({
        open: false,
        init() {
            const root = this.$el;
            const walk = (event: KeyboardEvent) => this.walkMenu(event);
            root.addEventListener('keydown', walk);
            unbind = () => root.removeEventListener('keydown', walk);
            layer = followLayer(this.$el, () => { this.open = false; });
            this.$watch('open', () => {
                if (!this.open) {
                    release?.();
                    release = undefined;
                }
                layer?.set(this.open);
                this.fitMenu();
            });
        },
        /** No taller than the room beside its trigger. A context menu sizes itself. */
        fitMenu() {
            unfollow?.();
            unfollow = undefined;
            const panel = this.$root.querySelector<HTMLElement>('.wc-dropdown-panel:not([data-wc-message-menu])');
            const trigger = this.$refs.trigger;
            if (!this.open || !panel || !trigger) return;
            const fit = () => {
                const { above, below } = roomBeside(trigger);
                panel.style.maxHeight = Math.max(120, Math.max(above, below)) + 'px';
            };
            fit();
            unfollow = followViewport(fit);
        },
        messagePanel() {
            return this.$root.querySelector<HTMLElement>(':scope > .wc-dropdown-panel[data-wc-message-menu]');
        },
        openMessageMenu(event: CustomEvent<{ x: number; y: number }>) {
            this.showMessageMenu(event.currentTarget as HTMLElement, event.detail.x, event.detail.y);
        },
        /** A message's menu lies in the top layer, at the pointer or beside its button. */
        showMessageMenu(menu: HTMLElement, x: number, y: number, button?: HTMLElement) {
            this.open = true;
            this.$nextTick(() => {
                if (!this.open || !menu.isConnected) return;
                release?.();
                const stop = positionMessageMenu(menu, x, y, () => { this.open = false; }, key => this.escapeDropdown(key), button);
                const row = menu.closest('[data-message-id]')?.id;
                const unmark = markMenuTarget(() => row ? document.getElementById(row) : null);
                release = () => {
                    unmark();
                    stop();
                };
            });
        },
        destroy() {
            release?.();
            unfollow?.();
            unbind?.();
            layer?.stop();
        },
        focusTrigger() {
            focusInPlace(this.$refs.trigger?.querySelector<HTMLElement>('button, a[href], [tabindex]'));
        },
        moveChoice,
        /** The arrow, Home and End keys walk the actions of a message's menu, also from its trigger. */
        walkMenu(event: KeyboardEvent) {
            if (!this.open || event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
            const panel = this.messagePanel();
            const items = [...panel?.querySelectorAll<HTMLElement>('button:not(:disabled), a[href]') ?? []]
                .filter(item => item.getClientRects().length > 0);
            const at = items.indexOf(document.activeElement as HTMLElement);
            const next = { ArrowDown: at + 1, ArrowUp: at < 0 ? -1 : at - 1, Home: 0, End: -1 }[event.key];
            if (!panel || next === undefined || !items.length) return;
            event.preventDefault();
            const item = items[(next + items.length) % items.length]!;
            focusInPlace(item);
            // A menu taller than the screen scrolls to the item, and nothing behind it does.
            const box = panel.getBoundingClientRect();
            const shown = item.getBoundingClientRect();
            panel.scrollTop += Math.min(0, shown.top - box.top) + Math.max(0, shown.bottom - box.bottom);
        },
        /** An attached menu flips above its trigger near the bottom edge. The joined corners follow it. */
        markSide() {
            const anchor = (this.$el as HTMLElement & { _x_anchor?: { y: number } })._x_anchor;
            if (this.open && anchor) this.$root.dataset.wcSide = anchor.y < 0 ? 'top' : 'bottom';
        },
        /** Opens a list of choices from its trigger, on the chosen one. */
        openChoices() {
            this.open = true;
            this.$nextTick(() => requestAnimationFrame(() => {
                this.$root.querySelector<HTMLElement>('[role="radio"][tabindex="0"]')?.focus();
            }));
        },
        toggle() {
            this.open = !this.open;
            // WebKit does not focus a clicked button. Escape has to start inside the
            // dropdown, or the widget around it takes the key and closes the chat.
            if (!this.open) return;
            this.focusTrigger();
            const menu = this.messagePanel();
            if (menu) this.showMessageMenu(menu, 0, 0, this.$refs.trigger);
        },
        escapeDropdown(event: KeyboardEvent) {
            if (!this.open) return;
            this.open = false;
            this.focusTrigger();
            event.stopPropagation();
        },
        selectItem(event: MouseEvent) {
            this.open = false;
            // A keyboard click has no detail. The trigger is where a dialog
            // opened by this selection will return focus.
            if (event.detail === 0) this.focusTrigger();
        },
    });
}

export function wirechatPopover() {
    let layer: ReturnType<typeof followLayer> | undefined;
    return component()({
        init() {
            layer = followLayer(this.$el, () => { this.popoverOpen = false; });
            this.$watch('popoverOpen', () => layer?.set(this.popoverOpen));
        },
        destroy() {
            layer?.stop();
        },
        popoverOpen: false,
        popoverArrow: false,
        popoverPosition: 'top',
        togglePopover() {
            this.popoverOpen = !this.popoverOpen;
            if (this.popoverOpen) this.$nextTick(() => this.positionPopover());
        },
        positionPopover() {
            if (!this.popoverOpen) return;
            const { popoverButton, popover } = this.$refs;
            if (!popoverButton?.isConnected || !popover) return;
            const bottom = popoverButton.getBoundingClientRect().bottom + 40 + popover.offsetHeight;
            this.popoverPosition = bottom > window.innerHeight ? 'top' : 'bottom';
        },
        closePopover(event: MouseEvent | KeyboardEvent) {
            if (!this.popoverOpen) return;
            this.popoverOpen = false;
            if (event.type === 'keydown') event.stopPropagation();
            if (event.detail === 0) this.$refs.popoverButton?.focus();
        },
    });
}
