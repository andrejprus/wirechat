/*
 * The application's own Vue screens. "vue" and "#wirechat/ui" are the runtime of the page (see
 * global-runtime.mjs), so the page loads this only where the server draws one of these screens.
 */
import { register } from '#wirechat/ui';
import type { Component } from 'vue';

// Each under the name of its case in AccountScreen, which the panel's slots send.
const screens: Record<string, Component> = {};

for (const [name, screen] of Object.entries(screens)) register(name, screen);
