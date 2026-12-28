import { focusInPlace } from './dom';
import { component, type Stop } from './alpine';
import { followLayer } from './layers';
import { positionMessageMenu } from './message-menu';

export function wirechatDropdown() {
    let release: Stop | undefined;
    let watching = false;
    let layer: ReturnType<typeof followLayer> | undefined;
    return component()({
        open: false,
        init() {
            layer = followLayer(this.$el, () => { this.open = false; });
            this.$watch('open', () => layer?.set(this.open));
        },
        openMessageMenu(event: CustomEvent<{ x: number; y: number }>) {
            const menu = event.currentTarget as HTMLElement;
            const { x, y } = event.detail;
            if (!watching) {
                watching = true;
                this.$watch('open', () => {
                    if (!this.open) {
                        release?.();
                        release = undefined;
                    }
                });
            }
            this.open = true;
            this.$nextTick(() => {
                if (!this.open || !menu.isConnected) return;
                release?.();
                release = positionMessageMenu(menu, x, y, () => { this.open = false; }, key => this.escapeDropdown(key));
            });
        },
        destroy() {
            release?.();
            layer?.stop();
        },
        focusTrigger() {
            focusInPlace(this.$refs.trigger?.querySelector<HTMLElement>('button, a[href], [tabindex]'));
        },
        toggle() {
            this.open = !this.open;
            // WebKit does not focus a clicked button. Escape has to start inside the
            // dropdown, or the widget around it takes the key and closes the chat.
            if (this.open) this.focusTrigger();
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
