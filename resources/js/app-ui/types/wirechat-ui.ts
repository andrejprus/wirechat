// The types of "#wirechat/ui", which global-runtime.mjs makes from the runtime of the page:
// the "ui" object of ui/boot.ts, register() and slot().

export declare const revision: number;
export declare const Avatar: typeof import('../../ui/kit/Avatar.vue').default;
export declare const Button: typeof import('../../ui/kit/Button.vue').default;
export declare const Dropdown: typeof import('../../ui/kit/Dropdown.vue').default;
export declare const DropdownItem: typeof import('../../ui/kit/DropdownItem.vue').default;
export declare const DropdownLink: typeof import('../../ui/kit/DropdownLink.vue').default;
export declare const ErrorState: typeof import('../../ui/kit/ErrorState.vue').default;
export declare const Glyph: typeof import('../../ui/kit/Glyph.vue').default;
export declare const HeaderButton: typeof import('../../ui/kit/HeaderButton.vue').default;
export declare const Icon: typeof import('../../ui/kit/Icon.vue').default;
export declare const OpenChatsDrawer: typeof import('../../ui/kit/OpenChatsDrawer.vue').default;
export declare const SettingsHeader: typeof import('../../ui/kit/SettingsHeader.vue').default;
export declare const SettingsIcon: typeof import('../../ui/kit/SettingsIcon.vue').default;
export declare const SettingsPage: typeof import('../../ui/kit/SettingsPage.vue').default;
export declare const SignOutForm: typeof import('../../ui/kit/SignOutForm.vue').default;
export declare const Skeleton: typeof import('../../ui/kit/Skeleton.vue').default;
export declare const Slot: typeof import('../../ui/kit/Slot').default;
export declare const UserStatus: typeof import('../../ui/kit/UserStatus.vue').default;
export declare const UiError: typeof import('../../ui/core/errors').UiError;
export declare const client: typeof import('../../ui/core/http').client;
export declare const emit: typeof import('../../ui/core/bridge').emit;
export declare const on: typeof import('../../ui/core/bridge').on;
export declare const openChat: typeof import('../../wirechat/alerts').openChat;
export declare const queue: typeof import('../../ui/core/queue').queue;
export declare const remember: typeof import('../../ui/core/memory').remember;
export declare const recall: typeof import('../../ui/core/memory').recall;
export declare const forget: typeof import('../../ui/core/memory').forget;
export declare const purge: typeof import('../../ui/core/memory').purge;
export declare const useScreen: typeof import('../../ui/core/mount').useScreen;
export declare const useStrings: typeof import('../../ui/core/strings').useStrings;

export declare const register: typeof import('../../ui/core/mount').register;
export declare const slot: typeof import('../../ui/core/mount').slot;

export type { ActionEntry, SlotEntry, SlotPlace } from '../../ui/core/slots';
