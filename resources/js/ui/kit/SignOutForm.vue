<script setup lang="ts">
import { csrfToken } from '../core/http';

defineProps<{ action: string }>();

const token = csrfToken();
</script>

<template>
    <form method="POST" :action="action" data-wc-sign-out>
        <input type="hidden" name="_token" :value="token" autocomplete="off">
        <slot />
    </form>
</template>
