<script setup lang="ts">
import { useStrings } from '../core/strings';
import Button from './Button.vue';
import Glyph from './Glyph.vue';

const emit = defineEmits<{ retry: [] }>();

const t = useStrings();
const reset = {
    name: 'reset',
    path: 'M16 9.300h5v-5M3 19.600v-5h5m-5 .1 3.200 3.1a8.300 8.300 0 0 0 13.800-3.7M4 10a8.300 8.300 0 0 1 13.800-3.7L21 9.300',
};
</script>

<template>
    <div data-wc-error="inline" data-state="error" role="alert" class="wc-error wc-error-inline">
        <span class="wc-error-art wc-gradient" aria-hidden="true">
            <Glyph name="warning" bare class="wc-error-icon"
                path="M12 9v3.8m0 3.4h.01M10.3 4 2.7 17.3A2 2 0 0 0 4.4 20.3h15.2a2 2 0 0 0 1.7-3L13.7 4a2 2 0 0 0-3.4 0Z" />
        </span>
        <div class="wc-error-copy">
            <p class="wc-error-text">{{ t('failed') }}</p>
        </div>
        <div class="wc-error-actions">
            <Button variant="plain" :icon="reset" dusk="shared-retry" class="wc-error-action wc-gradient-neutral" @click="emit('retry')">{{ t('retry') }}</Button>
        </div>
    </div>
</template>
