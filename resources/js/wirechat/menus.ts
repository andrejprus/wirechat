import { component } from './alpine';

export function wirechatDropdown() {
    return component()({
        open: false,
        focusTrigger() {
            this.$refs.trigger?.querySelector<HTMLElement>('button, a[href], [tabindex]')?.focus({ preventScroll: true });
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
    return component()({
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
