/*
 * The application's own Vue screens. "vue" and "#wirechat/ui" are the runtime of the page (see
 * global-runtime.mjs), so the page loads this only where it has that runtime: where the server draws
 * one of these screens, or the chat list or open chat, whose slots ask for them.
 */
import { register } from '#wirechat/ui';
import type { Component } from 'vue';
import AccountMenu from './AccountMenu.vue';
import DeployedVersion from './DeployedVersion.vue';
import OccasionCards from './OccasionCards.vue';

// Each under the name that a slot of the panel sends. One with endpoints is also a case of AccountScreen.
const screens: Record<string, Component> = {
    'app.account-menu': AccountMenu,
    'app.occasion-cards': OccasionCards,
    'app.deployed-version': DeployedVersion,
};

for (const [name, screen] of Object.entries(screens)) register(name, screen);
