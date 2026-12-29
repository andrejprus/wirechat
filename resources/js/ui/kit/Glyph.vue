<script setup lang="ts">
/** Twin of x-wirechat::glyph. The server sends the path with the name. */
withDefaults(defineProps<{
    name: string;
    path: string;
    mirror?: boolean;
    stroke?: string;
    bare?: boolean;
    flush?: boolean;
}>(), { mirror: false, stroke: '1.7', bare: false, flush: false });
</script>

<template>
    <svg :class="{ 'wc-glyph': !bare, 'wc-glyph-flush': flush && !bare, 'rtl:-scale-x-100': mirror }" viewBox="0 0 24 24" fill="none" stroke="currentColor"
        :stroke-width="stroke" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" :data-glyph="name">
        <path :d="path" />
    </svg>
</template>
