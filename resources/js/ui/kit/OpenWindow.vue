<script setup lang="ts">
import { useTemplateRef } from 'vue';
import { openWindow } from '../../wirechat/actions';

const props = withDefaults(defineProps<{ component: string; panel: string; widget?: boolean }>(), { widget: false });

const root = useTemplateRef<HTMLElement>('root');

function open(event: MouseEvent) {
    openWindow(event, root.value!, props.component, { conversation: null, widget: props.widget, panel: props.panel });
}
</script>

<template>
    <div ref="root" @click="open">
        <slot />
    </div>
</template>
