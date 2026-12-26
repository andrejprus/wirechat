import { component, type Id } from './alpine';
import type { AccessWire } from './access';

interface Banner {
    key: string;
    conversationId: Id;
    pendingCount: number;
    summary: string;
    latestRequestId: Id | null;
}

interface BannerUpdate {
    conversationId: Id;
    panel?: string;
    viewer?: string;
    count: number;
    summary?: string;
    latestRequestId?: Id | null;
}

// Each dismissal belongs to one panel, reviewer, group and latest request.
// Storage can be blocked in an embedded chat. Dismissal still works in memory.
export function wirechatJoinRequests(options: Banner) {
    const lifetime = 60 * 60 * 1000;
    return component<Pick<AccessWire, 'panel' | 'wirechatViewer'>>()({
        ...options,
        joinRequestsBannerDismissed: false,

        get dismissKey(): string {
            return this.key + '.' + (this.latestRequestId ?? 0);
        },
        init() {
            this.restoreDismissal();
        },
        restoreDismissal() {
            try {
                const expires = Number(window.localStorage.getItem(this.dismissKey));
                this.joinRequestsBannerDismissed = this.pendingCount > 0 && expires > Date.now();
                if (expires && !this.joinRequestsBannerDismissed) window.localStorage.removeItem(this.dismissKey);
            } catch {
                // Keep the current in-memory state when the host blocks storage.
            }
        },
        handleBannerUpdate(detail?: BannerUpdate) {
            if (!detail || !['string', 'number'].includes(typeof detail.conversationId)
                || String(detail.conversationId) !== String(this.conversationId)
                || (detail.panel != null && detail.panel !== this.$wire.panel)
                || (detail.viewer != null && detail.viewer !== this.$wire.wirechatViewer)) return;

            const count = Number(detail.count);
            if (!Number.isSafeInteger(count) || count < 0) return;
            const latest = detail.latestRequestId ?? null;
            if (!count || String(latest) !== String(this.latestRequestId)) this.joinRequestsBannerDismissed = false;
            this.pendingCount = count;
            this.summary = detail.summary ?? this.summary;
            this.latestRequestId = latest;
            this.restoreDismissal();
        },
        dismissBanner() {
            this.joinRequestsBannerDismissed = true;
            try {
                window.localStorage.setItem(this.dismissKey, String(Date.now() + lifetime));
            } catch {
                // Dismissed for this mount only.
            }
        },
    });
}

export function wirechatMemberLimit() {
    let timer: number | undefined;
    return component<{ $el: HTMLElement }>()({
        showError: false,
        warn(event: Event) {
            if (event.target !== this.$wire.$el && event.target !== window) return;
            clearTimeout(timer);
            this.showError = true;
            timer = setTimeout(() => { this.showError = false; }, 1500);
        },
        destroy() {
            clearTimeout(timer);
        },
    });
}

export function wirechatMembers() {
    return {
        openMemberMenu: null as Id | null,
        escapeMenu(event: KeyboardEvent, id: Id, toggle?: HTMLElement) {
            if (this.openMemberMenu !== id) return;
            event.stopPropagation();
            this.openMemberMenu = null;
            toggle?.focus();
        },
    };
}

export function wirechatPreset(keys: string[]) {
    return {
        keys,
        syncPreset(input: HTMLInputElement, preset: string) {
            const index = keys.indexOf(String(preset));
            input.value = String(index < 0 ? keys.length - 1 : index);
        },
    };
}
