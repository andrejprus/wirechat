<script setup lang="ts">
import Glyph from './Glyph.vue';

defineOptions({ inheritAttrs: false });

defineProps<{ id: string; label: string; placeholder: string; glyph: { name: string; path: string } }>();

const value = defineModel<string>({ required: true });
</script>

<template>
    <label :for="id" class="sr-only">{{ label }}</label>
    <div class="relative min-w-0 flex-1">
        <Glyph :name="glyph.name" :path="glyph.path" flush class="pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-zinc-500 dark:text-zinc-400" />
        <input v-bind="$attrs" :id="id" v-model="value"
            class="min-h-11 w-full rounded-full border-0 bg-zinc-100 ps-10 text-base text-zinc-900 outline-hidden focus:ring-2 focus:ring-primary-500 dark:bg-zinc-800 dark:text-white pe-4"
            type="search" maxlength="100" :aria-label="label" :placeholder="placeholder" autocomplete="off">
    </div>
</template>
