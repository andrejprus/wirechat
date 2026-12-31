<script setup lang="ts">
import { Avatar } from '#wirechat/ui';
import { onBeforeUnmount, onMounted, ref } from 'vue';

defineProps<{ avatar: string | null; presence: boolean; online: string }>();

const connected = ref(navigator.onLine);
const follow = () => { connected.value = navigator.onLine; };

onMounted(() => {
    window.addEventListener('online', follow);
    window.addEventListener('offline', follow);
    follow();
});
onBeforeUnmount(() => {
    window.removeEventListener('online', follow);
    window.removeEventListener('offline', follow);
});
</script>

<template>
    <span class="relative shrink-0">
        <Avatar :src="avatar" class="size-9" />
        <span v-if="presence" class="wc-online-dot" :class="{ hidden: !connected }">
            <span class="sr-only">{{ online }}</span>
        </span>
    </span>
</template>
