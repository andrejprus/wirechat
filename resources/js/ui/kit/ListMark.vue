<script setup lang="ts">
defineProps<{ icon: string; colour: string }>();
</script>

<template>
    <span aria-hidden="true" class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br text-base leading-none"
        :class="{
            'from-zinc-400/30 to-zinc-500/20': colour === 'zinc',
            'from-red-400/35 to-red-600/20': colour === 'red',
            'from-amber-300/40 to-amber-600/20': colour === 'amber',
            'from-emerald-400/35 to-emerald-600/20': colour === 'emerald',
            'from-sky-400/35 to-sky-600/20': colour === 'sky',
            'from-violet-400/35 to-violet-600/20': colour === 'violet',
            'from-pink-400/35 to-pink-600/20': colour === 'pink',
        }">{{ icon }}</span>
</template>
