// What the Vue runtime adds to the shared one.

import * as vue from 'vue';
import * as router from 'vue-router';
import { openChat } from '../wirechat/alerts';
import { emit, on } from './core/bridge';
import { UiError } from './core/errors';
import { client } from './core/http';
import { forget, purge, recall, remember } from './core/memory';
import { register, slot, useScreen } from './core/mount';
import { queue } from './core/queue';
import { useStrings } from './core/strings';
import Avatar from './kit/Avatar.vue';
import Button from './kit/Button.vue';
import Dropdown from './kit/Dropdown.vue';
import DropdownItem from './kit/DropdownItem.vue';
import DropdownLink from './kit/DropdownLink.vue';
import ErrorState from './kit/ErrorState.vue';
import Glyph from './kit/Glyph.vue';
import HeaderButton from './kit/HeaderButton.vue';
import Icon from './kit/Icon.vue';
import OpenChatsDrawer from './kit/OpenChatsDrawer.vue';
import SettingsHeader from './kit/SettingsHeader.vue';
import SettingsIcon from './kit/SettingsIcon.vue';
import SettingsPage from './kit/SettingsPage.vue';
import SignOutForm from './kit/SignOutForm.vue';
import Skeleton from './kit/Skeleton.vue';
import Slot from './kit/Slot';
import UserStatus from './kit/UserStatus.vue';
import { UI_REVISION } from './revision';

// The one Vue and router of the page: the application's own screens are built against these.
const runtime = {
    vue,
    router,
    ui: {
        revision: UI_REVISION,
        Avatar, Button, Dropdown, DropdownItem, DropdownLink, ErrorState, Glyph, HeaderButton, Icon, OpenChatsDrawer,
        SettingsHeader, SettingsIcon, SettingsPage, SignOutForm, Skeleton, Slot, UserStatus,
        UiError, client, emit, on, openChat, queue, remember, recall, forget, purge, useScreen, useStrings,
    },
    register,
    slot,
};

declare global {
    interface Window {
        // Named apart from the object above: a component's own type may not hang on it.
        Wirechat?: {
            vue: typeof vue;
            router: typeof router;
            ui: Omit<typeof import('#wirechat/ui'), 'register' | 'slot'>;
            register: typeof register;
            slot: typeof slot;
        };
    }
}

window.Wirechat = runtime;

// A Livewire component that opens a window has to know what this tab's runtime can draw.
function sendRevision() {
    window.Livewire.interceptRequest?.(({ request }) => {
        request.options.headers['X-Wirechat-Ui'] = String(UI_REVISION);
    });
}

if (window.Livewire) sendRevision();
else document.addEventListener('livewire:init', sendRevision, { once: true });
