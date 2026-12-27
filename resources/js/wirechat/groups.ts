import { component, type Id, type Stop } from './alpine';
import type { AccessWire } from './access';
import { followLayer } from './layers';

interface GroupActions {
    interceptMessage(name: 'updateGroupName' | 'loadMore', callback: (hooks: {
        onSuccess(handler: (hooks: { onMorphed(handler: Stop): void }) => void): void;
    }) => void): Stop;
}

export function wirechatGroupField() {
    let stop: Stop | undefined;
    return component<GroupActions>()({
        editing: false,
        init() {
            // Only the name has a submit action. The description already saves on blur.
            if (!(this.$root instanceof HTMLFormElement)) return;
            stop = this.$wire.interceptMessage('updateGroupName', ({ onSuccess }) => {
                onSuccess(({ onMorphed }) => onMorphed(() => {
                    const input = this.$refs.groupNameInput;
                    if (!input?.isConnected) return;
                    // A slow response must not take focus back from another control.
                    if (document.activeElement !== document.body && !this.$root.contains(document.activeElement)) {
                        this.editing = input.hasAttribute('aria-invalid');
                        return;
                    }
                    if (input.hasAttribute('aria-invalid')) this.edit(input);
                    else this.finish();
                }));
            });
        },
        edit(input: HTMLElement) {
            this.editing = true;
            this.$nextTick(() => input.focus());
        },
        finish() {
            this.editing = false;
            this.$nextTick(() => this.$refs.editButton?.focus());
        },
        destroy() {
            stop?.();
        },
    });
}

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
    let stop: Stop | undefined;
    let layer: ReturnType<typeof followLayer> | undefined;
    return component<GroupActions>()({
        openMemberMenu: null as Id | null,
        init() {
            layer = followLayer(this.$el, () => { this.openMemberMenu = null; });
            this.$watch('openMemberMenu', () => layer?.set(this.openMemberMenu !== null));
            stop = this.$wire.interceptMessage('loadMore', ({ onSuccess }) => {
                const last = this.$refs.members?.lastElementChild;
                const dialog = this.$root.closest('[role=dialog]');
                const button = this.$refs.loadMembers;
                if (!last || !button) return;

                // Disabling or removing the pager can drop keyboard focus on the document.
                onSuccess(({ onMorphed }) => onMorphed(() => {
                    if (!last.isConnected || last.closest('[inert]')) return;
                    if (![button, document.body, dialog].includes(document.activeElement)) return;
                    const next = last.nextElementSibling;
                    if (next instanceof HTMLElement) {
                        (next.querySelector<HTMLElement>('button[aria-expanded]') ?? next).focus();
                    }
                }));
            });
        },
        destroy() {
            stop?.();
            layer?.stop();
        },
        toggleMemberMenu(id: Id) {
            this.openMemberMenu = this.openMemberMenu === id ? null : id;
        },
        closeMemberMenu() {
            this.openMemberMenu = null;
        },
        escapeMenu(event: KeyboardEvent, id: Id, toggle?: HTMLElement) {
            if (this.openMemberMenu !== id) return;
            event.stopPropagation();
            this.closeMemberMenu();
            toggle?.focus();
        },
    });
}

export function wirechatMemberRow(memberMenuId: Id) {
    return component<unknown, ReturnType<typeof wirechatMembers>>()({
        memberMenuId,
        destroy() {
            if (this.openMemberMenu === memberMenuId) this.closeMemberMenu();
        },
    });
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
