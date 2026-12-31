<script setup lang="ts">
import Button from './Button.vue';
</script>

<template>
    <Button variant="plain" class="cursor-pointer inline-flex size-9 items-center justify-center rounded-full text-zinc-600 transition-colors hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
        <slot />
    </Button>
</template>
