<script setup lang="ts">
/** Twins of the x-wirechat::icons.* that screens draw by name. */
import Glyph from './Glyph.vue';

defineProps<{ name: 'chevron-down-bold' | 'chevron-left' | 'x' }>();
</script>

<template>
    <svg v-if="name === 'chevron-down-bold'" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6" /></svg>
    <svg v-else-if="name === 'chevron-left'" class="dark:text-white size-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
    </svg>
    <Glyph v-else name="x" path="M6 18 18 6M6 6l12 12" bare stroke="1.9" xmlns="http://www.w3.org/2000/svg" class="size-5 text-gray-500 dark:text-zinc-50" />
</template>
