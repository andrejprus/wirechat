/*
 * What a host application declares on its panel (uiSlot, messageMenuEntry), as the endpoints of the
 * chat list and of an open chat send it. A screen looks a component name up among the components
 * that were registered with the runtime and passes over an unknown one: the string itself never
 * reaches `:is`.
 */

export type SlotPlace = 'list.header' | 'list.notice' | 'list.footer' | 'chat.header' | 'chat.notice' | 'pane.welcome';

export interface SlotEntry {
    place: SlotPlace;
    /** The name the application registered its component under. */
    component: string;
    data: Readonly<Record<string, unknown>>;
}

/** Opens a window of the modal host. */
export interface ModalAction {
    type: 'modal';
    component: string;
    /** The entry's own. The screen adds what the menu belongs to: conversation, token, widget, panel. */
    arguments: Readonly<Record<string, string | number | boolean | null>>;
}

export interface ActionEntry {
    key: string;
    /** Translated. */
    label: string;
    icon: { name: string; path: string };
    action: ModalAction;
}

/**
 * A list or a chat that was read afresh carries `slots`. A reply without them, such as paging, a
 * reload or a catch-up, leaves what the screen shows in place.
 */
export interface SlottedReply {
    slots?: SlotEntry[];
}

/** In `head` of a reply with messages; the `entries` of a row name those that its menu offers. */
export interface MessageEntries {
    messageEntries: ActionEntry[];
}
