<script setup lang="ts">
import { onBeforeUnmount, ref, useTemplateRef, watch } from 'vue';
import { whenStatusEnds } from '../../wirechat/status-expiry';

const props = defineProps<{
    status: { emoji: string | null; text: string; left: number | null };
}>();

const root = useTemplateRef<HTMLElement>('root');
const ended = ref(false);
let stop: (() => void) | undefined;

watch(() => props.status, ({ left }) => {
    stop?.();
    ended.value = false;
    stop = left === null ? undefined : whenStatusEnds(left, () => {
        ended.value = true;
        root.value?.dispatchEvent(new CustomEvent('wc-status-ended', { bubbles: true }));
    });
}, { immediate: true, flush: 'post' });

onBeforeUnmount(() => stop?.());
</script>

<template>
    <span ref="root" class="wc-user-status flex min-w-0 items-center gap-1 text-zinc-600 dark:text-zinc-400" data-wc-text-status :hidden="ended">
        <span v-if="status.emoji" class="shrink-0" aria-hidden="true">{{ status.emoji }}</span>
        <span class="min-w-0 truncate" dir="auto" :title="status.text">{{ status.text }}</span>
    </span>
</template>
