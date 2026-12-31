import { focusInPlace, containingWidget, wireComponent, MENU_ANCHOR } from './dom';
import { component, type ChatEvent, type Id, type Stop } from './alpine';

interface OpenDialog {
    component: string;
    arguments: {
        widget: boolean;
        panel: string | null;
        conversation?: Id | null;
        [key: string]: unknown;
    };
    modalAttributes?: { focusSetting?: string; withList?: boolean };
}

// WebKit does not always focus a button on pointer clicks. A keyboard click
// should keep the existing return target, such as the settings search field.
export function focusButton(event: MouseEvent, selector = 'button') {
    if (event.detail > 0 && event.target instanceof Element) {
        focusInPlace(event.target.closest<HTMLElement>(selector));
    }
}

/** Follows the messages one chat takes away, not those of a chat nested around or in it. */
export function onMessagesRemoved(chat: Element, removed: (ids: number[]) => void): Stop {
    const listener = (event: Event) => {
        if (event.target === chat) removed((event as CustomEvent<{ ids: number[] }>).detail.ids);
    };
    chat.addEventListener('wc-messages-removed', listener);

    return () => chat.removeEventListener('wc-messages-removed', listener);
}

/** Follows the messages of one chat that somebody changed after they were shown. */
export function onMessageChanged(chat: Element, changed: (id: number) => void): Stop {
    const listener = (event: Event) => {
        if (event.target === chat) changed((event as CustomEvent<{ id: number }>).detail.id);
    };
    chat.addEventListener('wc-message-changed', listener);

    return () => chat.removeEventListener('wc-message-changed', listener);
}

export function scopeChat(event: ChatEvent, widgetId?: string) {
    if (widgetId && event.detail?.conversation != null) {
        event.detail.arguments = { ...event.detail.arguments, widgetId };
    }
}

export function widgetOwner(trigger: HTMLElement) {
    return containingWidget(trigger)?.getAttribute('wire:id')
        ?? trigger.closest<HTMLElement>('[data-wc-widget-owner]')?.dataset.wcWidgetOwner;
}

const inDialog = (element: Element) => Boolean(element.closest('[data-wc-modal-host]'));

/** Closes the chat's drawer, and the shared dialog where the page asking is shown in it. */
export function closeChatPages(trigger: HTMLElement) {
    window.Livewire.dispatch('closeChatDrawer', { force: true, widgetId: widgetOwner(trigger) });
    if (inDialog(trigger)) window.Livewire.dispatch('closeWirechatModal', { force: true });
}

export function openDrawer(trigger: HTMLElement, type: 'ChatDrawer' | 'ChatListDrawer', detail: OpenDialog) {
    const widget = containingWidget(trigger);
    const owner = widgetOwner(trigger);
    // A page of the chat's drawer that is asked for from the shared dialog opens in that dialog:
    // the drawer lies under it, and a page such as the one of an encrypted chat has none.
    if (type === 'ChatDrawer' && inDialog(trigger)) {
        window.Livewire.dispatch('openWirechatModal', { ...detail, modalAttributes: { ...detail.modalAttributes, widgetId: owner } });
        return;
    }
    if (!widget && !owner) {
        window.Livewire.dispatch('open' + type, detail);
        return;
    }

    // A dialog can be outside the widget in the shared modal. If its owner
    // has already gone away, never send its action to another widget.
    const root = widget ?? (owner ? window.Livewire.find(owner)?.$el : null);
    const drawer = root?.querySelector('[data-modal-type=' + type + ']')?.parentElement;
    wireComponent(drawer)?.$dispatchSelf('open' + type, detail);
}

interface ListDrawerOptions {
    focusSetting?: string | null;
    withList?: boolean;
}

/** A page of the chat list's drawer, asked for from an entry of a menu or from a button. */
export function openListDrawer(trigger: HTMLElement, detail: OpenDialog, options?: ListDrawerOptions) {
    const modalAttributes = {
        ...(options?.focusSetting ? { focusSetting: options.focusSetting } : {}),
        ...(options?.withList ? { withList: true } : {}),
    };
    if (Object.keys(modalAttributes).length) {
        detail = { ...detail, modalAttributes };
    }
    // A menu closes on the pick and takes its item with it: the window returns to the menu's button.
    focusInPlace(trigger.closest(MENU_ANCHOR)?.querySelector<HTMLElement>('[aria-expanded]'));
    openDrawer(trigger, 'ChatListDrawer', detail);
}

/** A window of the modal host, asked for by a button or a menu entry. */
export function openWindow(event: MouseEvent, trigger: HTMLElement, name: string, args: OpenDialog['arguments'], wholeScreen = false) {
    focusButton(event);
    window.Livewire.dispatch('openWirechatModal', {
        component: name,
        arguments: args,
        modalAttributes: { widgetId: widgetOwner(trigger), ...(wholeScreen ? { settingsWindow: true } : {}) },
    });
}

export function wirechatActions() {
    return component()({
        openWirechatModal(event: MouseEvent, name: string, args: OpenDialog['arguments'], wholeScreen = false) {
            openWindow(event, this.$el, name, args, wholeScreen);
        },
        openChatDrawer(event: MouseEvent, detail: OpenDialog) {
            focusButton(event);
            openDrawer(this.$el, 'ChatDrawer', detail);
        },
        openChatListDrawer(detail: OpenDialog, options?: ListDrawerOptions) {
            openListDrawer(this.$el, detail, options);
        },
    });
}
