<script setup lang="ts">
defineProps<{ data: { text: string } }>();
</script>

<template>
    <p class="text-center text-sm text-zinc-500 dark:text-zinc-400 shrink-0 px-4 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))]" dir="auto">{{ data.text }}</p>
</template>
