<script setup lang="ts">
defineProps<{ name: 'edit' | 'appearance' | 'language' | 'shield' | 'logout' }>();
</script>

<template>
    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85"
        stroke-linecap="round" stroke-linejoin="round" class="size-5 shrink-0">
        <template v-if="name === 'edit'">
            <path d="M14.5 5.5 18.5 9.5M4 20l5-1 11-11a2.83 2.83 0 0 0-4-4L5 15z" />
        </template>
        <template v-else-if="name === 'appearance'">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 3a9 9 0 0 1 0 18Z" fill="currentColor" />
        </template>
        <template v-else-if="name === 'language'">
            <circle cx="12" cy="12" r="9.5" />
            <ellipse cx="12" cy="12" rx="4" ry="9.5" />
            <path d="M3 12h18" />
        </template>
        <template v-else-if="name === 'shield'">
            <path d="M12 3 5 6v5c0 4.6 2.9 8.2 7 10 4.1-1.8 7-5.4 7-10V6z" />
            <path d="m9 12 2 2 4-4" />
        </template>
        <template v-else-if="name === 'logout'">
            <path d="M11 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5m5-13 5 5-5 5M9 12h12" />
        </template>
    </svg>
</template>
