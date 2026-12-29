<script setup lang="ts">
/** Twin of x-wirechat::button. "plain" adds no classes of its own. */
import { computed } from 'vue';
import Glyph from './Glyph.vue';

const props = withDefaults(defineProps<{
    type?: 'button' | 'submit' | 'reset';
    variant?: 'default' | 'plain' | 'icon' | 'primary' | 'secondary' | 'filled' | 'outline' | 'link' | 'danger' | 'subtle';
    size?: 'base' | 'sm' | 'link' | 'lg';
    fullWidth?: boolean;
    icon?: { name: string; path: string } | undefined;
    iconClass?: string;
    iconMirror?: boolean;
    iconFlush?: boolean;
}>(), { type: 'button', variant: 'default', size: 'base', fullWidth: false, icon: undefined, iconClass: '', iconMirror: false, iconFlush: false });

const classes = computed(() => {
    const { variant, size, fullWidth } = props;
    if (variant === 'plain') return [];

    const box = variant !== 'link' && variant !== 'icon';
    const padded = variant !== 'link' && variant !== 'icon' && size !== 'link';

    return [
        {
            'inline-flex items-center justify-center gap-1 transition-all rounded-lg font-medium focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-zinc-900 disabled:cursor-not-allowed disabled:opacity-60': box,
            'inline-flex items-center': variant === 'link',
            'text-sm': variant === 'link' || (variant !== 'icon' && size === 'link'),
            'px-4 py-2  text-sm': padded && size === 'sm',
            'px-4 py-2.5 text-sm': padded && size === 'base',
            'px-4 py-3 text-sm': padded && size === 'lg',
            'grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-zinc-600 outline-hidden transition-colors hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-zinc-300 dark:hover:bg-zinc-800': variant === 'icon',
            'wc-gradient bg-[var(--primary-600)] text-white hover:bg-[var(--primary-700)]': variant === 'primary',
            'wc-gradient-neutral text-gray-900 border border-zinc-200 dark:border-zinc-600/70 dark:text-white bg-white dark:bg-zinc-800/80 hover:bg-zinc-100/60 dark:hover:bg-zinc-800/90': variant === 'secondary',
            'wc-gradient-neutral text-gray-900   dark:text-white bg-zinc-200/60 dark:bg-zinc-800/60   hover:bg-zinc-100/60  dark:hover:bg-zinc-800/90': variant === 'filled',
            'border border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] bg-transparent text-gray-900 dark:text-white hover:bg-[var(--wc-light-secondary)]/60 dark:hover:bg-[var(--wc-dark-secondary)]/60': variant === 'outline',
            'rounded-none p-0 font-medium text-[var(--primary-600)] dark:text-[var(--primary-400)] hover:underline': variant === 'link',
            'border border-red-300 bg-white text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-zinc-900 dark:text-red-400 dark:hover:bg-red-950': variant === 'danger',
            ' bg-transparent text-gray-600 dark:text-gray-400 hover:bg-zinc-300/60 dark:hover:bg-zinc-800/60': variant === 'subtle',
            'wc-gradient-neutral text-gray-900 border  border-zinc-200 dark:border-zinc-600/70 dark:text-white shadow-xs dark:shadow-none dark:bg-zinc-800/80  hover:bg-zinc-100/60 dark:hover:bg-zinc-800/90': variant === 'default',
            'w-full': fullWidth,
            'justify-center': fullWidth && variant === 'link',
        },
    ];
});
</script>

<template>
    <button :type="type" :data-wc-button="variant" :class="classes"><template v-if="icon"><Glyph :name="icon.name" :path="icon.path" :mirror="iconMirror" :flush="iconFlush || variant === 'icon'" :class="iconClass" />{{ ' ' }}</template><slot /></button>
</template>
