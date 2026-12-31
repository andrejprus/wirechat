<script setup lang="ts">
import { computed, onBeforeUnmount, watch } from 'vue';
import { emit as announce } from '../../core/bridge';
import { useScreen } from '../../core/mount';
import { routedChat } from '../../core/router';
import OpenChat from './OpenChat.vue';
import type { Answer } from './types';

interface State {
    data?: Answer;
    refused?: { status: number; code: string; message: string };
}

const { element, state, source } = useScreen<State>();
const { panel } = source!;
const address = (source!.config as { chat: string | null }).chat;

const current = computed(() => routedChat.value ? routedChat.value.id : address);

let initial = state && address !== null ? { data: state.data ?? null, refused: state.refused ?? null } : null;
function first(chat: string) {
    return chat === address ? initial : null;
}

const pane = element.closest<HTMLElement>('[data-wc-vue-main]');
const list = pane?.parentElement?.querySelector<HTMLElement>(':scope > [data-wc-chat-list-pane]');
const welcome = pane?.parentElement?.querySelector<HTMLElement>(':scope > [data-wc-welcome]');

function lay(open: boolean) {
    pane?.classList.toggle('hidden', !open);
    welcome?.classList.toggle('contents', !open);
    welcome?.classList.toggle('hidden', open);
    list?.classList.toggle('hidden', open);
    list?.classList.toggle('grid', !open);
    list?.classList.toggle('w-full', !open);
}

watch(current, (chat, previous) => {
    lay(chat !== null);
    if (previous !== undefined) {
        initial = null;
        window.Livewire?.dispatch('closeChatDrawer', { force: true });
        if (previous !== null) announce('chat-closed', { conversation: previous });
    }
    if (chat !== null) announce('chat-opened', { conversation: chat, panel });
}, { immediate: true });

onBeforeUnmount(() => {
    initial = null;
});
</script>

<template>
    <OpenChat v-if="current !== null" :key="current" :conversation="current" :initial="first(current)" />
</template>
