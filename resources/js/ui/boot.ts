// What the Vue runtime adds to the shared one.

import * as vue from 'vue';
import * as router from 'vue-router';
import { emit, on } from './core/bridge';
import { UiError } from './core/errors';
import { client } from './core/http';
import { forget, purge, recall, remember } from './core/memory';
import { register, useScreen } from './core/mount';
import { queue } from './core/queue';
import { useStrings } from './core/strings';
import Skeleton from './kit/Skeleton.vue';
import { UI_REVISION } from './revision';

// The one Vue and router of the page: the application's own screens are built against these.
const runtime = {
    vue,
    router,
    ui: { revision: UI_REVISION, Skeleton, UiError, client, emit, on, queue, remember, recall, forget, purge, useScreen, useStrings },
    register,
};

declare global {
    interface Window {
        // Named apart from the object above: a component's own type may not hang on it.
        Wirechat?: {
            vue: typeof vue;
            router: typeof router;
            ui: Omit<typeof import('#wirechat/ui'), 'register'>;
            register: typeof register;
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
