import { component } from './alpine';

interface Toast {
    message: string;
    type?: string;
}

export function wirechatToast() {
    let timer: number | undefined;
    let deadline = 0;
    let remaining = 0;
    let revision = 0;
    let hovering = false;
    let focused = false;

    return component()({
        message: '',
        type: 'default',
        bannerVisible: false,
        announcement: '',

        announce(detail?: Toast) {
            if (typeof detail?.message !== 'string') return;
            const current = ++revision;
            this.message = detail.message;
            this.type = detail.type || 'default';
            this.bannerVisible = true;
            this.announcement = '';
            // Repeated messages need separate changes in the live region.
            this.$nextTick(() => {
                if (current === revision) this.announcement = this.message;
            });
            clearTimeout(timer);
            timer = undefined;
            remaining = 3000;
            this.resume();
        },

        hold(reason: 'hover' | 'focus', active: boolean) {
            if (reason === 'hover') hovering = active;
            else focused = active;
            if (!hovering && !focused) {
                this.resume();
            } else if (timer !== undefined) {
                clearTimeout(timer);
                timer = undefined;
                remaining = Math.max(0, deadline - performance.now());
            }
        },

        resume() {
            if (!this.bannerVisible || hovering || focused || timer !== undefined) return;
            deadline = performance.now() + remaining;
            timer = setTimeout(() => this.closeToast(), remaining);
        },

        closeToast() {
            clearTimeout(timer);
            timer = undefined;
            hovering = focused = false;
            this.bannerVisible = false;
            revision++;
        },

        destroy() {
            clearTimeout(timer);
            revision++;
        },
    });
}

interface Tooltip {
    tooltipVisible: boolean;
    tooltipPosition: string;
    tooltipText: string;
    tooltipArrow: boolean;
}

export function wirechatTooltip(options: Tooltip) {
    let described: Element | null = null;

    return component()({
        ...options,
        tooltipId: '',
        init() {
            this.tooltipId = this.$id('wc-tooltip');
        },
        describe(event: FocusEvent) {
            if (!(event.target instanceof Element)) return;
            this.clearDescription();
            described = event.target;
            const ids = described.getAttribute('aria-describedby')?.split(/\s+/).filter(Boolean) ?? [];
            described.setAttribute('aria-describedby', [...ids, this.tooltipId].join(' '));
            this.tooltipVisible = true;
        },
        clearDescription() {
            if (!described) return;
            // Keep descriptions supplied by the host, including validation errors.
            const ids = described.getAttribute('aria-describedby')?.split(/\s+/)
                .filter(id => id && id !== this.tooltipId);
            if (ids?.length) described.setAttribute('aria-describedby', ids.join(' '));
            else described.removeAttribute('aria-describedby');
            described = null;
        },
        leave() {
            if (!this.$refs.content?.contains(document.activeElement)) this.hide();
        },
        hide() {
            this.clearDescription();
            this.tooltipVisible = false;
        },
        escape(event: KeyboardEvent) {
            if (!this.tooltipVisible) return;
            this.hide();
            event.stopPropagation();
        },
        destroy() {
            this.clearDescription();
        },
    });
}
