<script setup lang="ts">
/**
 * Twin of x-wirechat::settings-page. Its "wc-settings-page" element is the mount point, which the
 * server draws as the root of the window: the header and the body go straight into it.
 */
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
