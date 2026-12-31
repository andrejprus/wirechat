<script setup lang="ts">
import Glyph from './Glyph.vue';

defineProps<{ glyph: { name: string; path: string }; label: string; mirror?: boolean }>();
</script>

<template>
    <button type="button" :aria-label="label" :title="label"
        class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-zinc-600 outline-hidden transition-colors hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-zinc-300 dark:hover:bg-zinc-800">
        <Glyph :name="glyph.name" :path="glyph.path" :mirror="mirror" flush class="size-5" />
    </button>
</template>
