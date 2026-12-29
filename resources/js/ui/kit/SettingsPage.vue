<script setup lang="ts">
import SettingsHeader from './SettingsHeader.vue';

defineProps<{
    title: string;
    titleId: string;
    headingDusk?: string;
    home?: boolean;
    close?: string;
}>();
</script>

<template>
    <SettingsHeader :title="title" :title-id="titleId" :dusk="headingDusk" :home="home" :close="close" />

    <slot />
</template>
