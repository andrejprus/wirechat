<script setup lang="ts">
import Glyph from './Glyph.vue';

defineProps<{ glyph: { name: string; path: string }; title: string; hint?: string | null }>();
</script>

<template>
    <div class="wc-empty">
        <span class="wc-empty-art"><Glyph :name="glyph.name" :path="glyph.path" bare class="wc-empty-icon" /></span>
        <p class="wc-empty-title">{{ title }}</p>
        <p v-if="hint" class="wc-empty-hint">{{ hint }}</p>
    </div>
</template>
