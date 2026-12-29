<script setup lang="ts">
/** Twin of x-wirechat::settings-header. The screen's strings name "back" and "close". */
import { emitFrom } from '../core/bridge';
import { useStrings } from '../core/strings';
import Icon from './Icon.vue';

const props = withDefaults(defineProps<{
    title: string;
    titleId: string;
    dusk?: string | undefined;
    home?: boolean;
    /** The event that closes the window. */
    close?: string | undefined;
}>(), { dusk: undefined, home: false, close: 'closeChatListDrawer' });

const t = useStrings();

/** Without "force" the window steps back, with it everything closes. */
function send(event: Event, detail?: { force: true }) {
    emitFrom(event.currentTarget as Element, props.close, detail);
}
</script>

<template>
    <header class="flex shrink-0 items-center gap-2 px-3 py-2.5">
        <button v-if="!home" type="button" dusk="settings-back" @click="send($event)"
            class="inline-flex size-10 shrink-0 items-center justify-center rounded-full text-zinc-600 hover:bg-zinc-200 dark:text-zinc-300 dark:hover:bg-zinc-800"
            :aria-label="t('back')">
            <Icon name="chevron-left" class="size-5 rtl:rotate-180" />
        </button>
        <h2 data-wc-dialog-title :id="titleId" class="min-w-0 flex-1 text-start text-lg leading-6 font-semibold wrap-anywhere" :class="{ 'ps-1': home }" :dusk="dusk">
            {{ title }}
        </h2>
        <button type="button" dusk="settings-close" @click="send($event, { force: true })"
            class="inline-flex size-10 shrink-0 items-center justify-center rounded-full text-zinc-600 hover:bg-zinc-200 dark:text-zinc-300 dark:hover:bg-zinc-800"
            :aria-label="t('close')">
            <Icon name="x" class="size-5" />
        </button>
    </header>
</template>
