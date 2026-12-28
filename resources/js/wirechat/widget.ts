import { focusInPlace, containingWidget } from './dom';
import { component, type ChatEvent, type Id } from './alpine';
import { panelAccess } from './access';
import { scopeChat } from './actions';
import { holdRemovedPanes } from './fade';

interface Widget {
    $id: string;
    $el: HTMLElement;
    panel: string;
    wirechatViewer: string;
    selectedConversationId: Id | null;
    activeWirechatWidgetComponent: string | null;
    widgetComponents: Record<string, { conversation: Id; modalAttributes: { closeOnEscape: boolean } }>;
    dispatch(name: string, detail: object): void;
    destroyChatWidget(id: string): Promise<void>;
}

export function wirechatWidgetShell() {
    return component<Widget>()({
        ...panelAccess(),
        get chatIsOpen(): boolean {
            return this.$wire.selectedConversationId !== null;
        },
        scopeChat,
    });
}

export function ChatWidget() {
    let stopGhosts: (() => void) | undefined;

    return component<Widget>()({
        show: false,
        activeWidgetComponent: '',
        conversation: null as Id | null,
        focusOnClose: null as Id | null,
        /** The chat that stays on show while its panel fades out. */
        closingComponent: '',
        closingTimeout: undefined as number | undefined,
        frame: 0,
        generation: 0,

        init() {
            // A chat the server replaces stays in place until the next one has faded in.
            stopGhosts = holdRemovedPanes(this.$el, 240);
            this.$watch('$wire.activeWirechatWidgetComponent', id => {
                if (!id) {
                    this.closeWidget(false);
                    this.restoreRowFocus();
                }
            });
            if (this.$wire.activeWirechatWidgetComponent) {
                this.setActiveWidgetComponent(this.$wire.activeWirechatWidgetComponent);
            }
        },
        destroy() {
            stopGhosts?.();
            this.cancelPending();
        },
        cancelPending() {
            this.generation++;
            cancelAnimationFrame(this.frame);
            if (this.closingTimeout !== undefined) clearTimeout(this.closingTimeout);
            this.closingTimeout = undefined;
            this.closingComponent = '';
        },
        onWidgetChange(event: CustomEvent<{ id: string }>) {
            if ((event.target === window || event.target === this.$wire.$el) && event.detail?.id) {
                this.setActiveWidgetComponent(event.detail.id);
            }
        },
        onWidgetClose(event: ChatEvent) {
            if (this.accepts(event)) this.closeWidget();
        },
        accepts(event: ChatEvent) {
            const target = event.target instanceof Element ? event.target : null;
            const source = containingWidget(target);
            const owner = event.detail?.arguments?.widgetId ?? target?.closest<HTMLElement>('[data-wc-widget-owner]')?.dataset.wcWidgetOwner;
            const panel = event.detail?.arguments?.panel ?? event.detail?.panel;
            const conversation = event.detail?.conversation;
            return (!source || source === this.$wire.$el)
                && (!owner || owner === this.$wire.$id)
                && (!panel || panel === this.$wire.panel)
                && (conversation == null || String(conversation) === String(this.conversation));
        },
        closeChatWidgetOnEscape(event: KeyboardEvent) {
            const entry = this.$wire.widgetComponents[this.activeWidgetComponent];
            if (!this.show || !entry?.modalAttributes.closeOnEscape || event.defaultPrevented) return;
            // A native dialog (pins, the photo viewer) takes its own Escape; the chat stays.
            if (event.target instanceof Element && event.target.closest('dialog')) return;

            const params = { id: this.activeWidgetComponent, closing: true };
            const child = this.$refs[this.activeWidgetComponent]?.firstElementChild?.getAttribute('wire:id');
            if (child) window.Livewire.find(child)?.$dispatchSelf('closingModalOnEscape', params);
            if (params.closing) {
                event.stopPropagation();
                this.closeWidget();
            }
        },
        closeDrawer() {
            this.$wire.dispatch('closeChatDrawer', { force: true, widgetId: this.$wire.$id });
        },
        restoreRowFocus() {
            const conversation = this.focusOnClose;
            if (conversation == null) return;
            this.focusOnClose = null;
            const generation = this.generation;
            this.$nextTick(() => {
                if (this.generation !== generation || !this.$el.isConnected) return;
                if (document.activeElement !== document.body && !this.$el.contains(document.activeElement)) return;
                const key = CSS.escape('conversation-' + conversation);
                const row = this.$wire.$el.querySelector('#' + key + ', [data-wc-row=' + key + ']');
                focusInPlace(row?.querySelector<HTMLElement>('[data-internal-chat-action]'));
            });
        },
        closeWidget(reset = true) {
            if (!this.show) return;

            const id = this.activeWidgetComponent;
            const conversation = this.conversation;
            this.focusOnClose = this.$el.contains(document.activeElement) ? conversation : null;
            this.cancelPending();
            this.show = false;
            this.closingComponent = id;
            this.closingTimeout = setTimeout(() => { this.closingComponent = ''; }, 240);
            this.activeWidgetComponent = '';
            this.conversation = null;
            this.closeDrawer();
            this.$wire.dispatch('chat-closed', { conversation });

            // A late close must never clear a subsequent selection.
            if (reset) this.$wire.destroyChatWidget(id);
        },
        setActiveWidgetComponent(id: string) {
            const entry = this.$wire.widgetComponents[id];
            if (!entry || id !== this.$wire.activeWirechatWidgetComponent || this.activeWidgetComponent === id) return;

            // The server mounts exactly one chat. Its predecessor can no
            // longer be selected as a back target, even during a switch.
            if (this.show) this.closeDrawer();
            this.cancelPending();
            this.activeWidgetComponent = id;
            this.conversation = entry.conversation;
            this.focusOnClose = null;
            this.show = true;

            const generation = this.generation;
            this.$nextTick(() => {
                if (this.generation !== generation) return;
                this.frame = requestAnimationFrame(() => {
                    if (this.generation !== generation || !this.$el.isConnected) return;
                    focusInPlace(this.$refs[id]?.querySelector<HTMLElement>('[autofocus]'));
                    this.$el.dispatchEvent(new CustomEvent('scroll-bottom', { bubbles: true }));
                });
            });
        },
    });
}
