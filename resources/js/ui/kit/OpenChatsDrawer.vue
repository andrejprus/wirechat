<script setup lang="ts">
import { openListDrawer } from '../../wirechat/actions';

const props = withDefaults(defineProps<{
    component: string;
    panel: string;
    widget?: boolean;
    focusSetting?: string | undefined;
    withList?: boolean;
}>(), { widget: false, focusSetting: undefined, withList: false });

function open(event: MouseEvent) {
    openListDrawer(event.currentTarget as HTMLElement,
        { component: props.component, arguments: { widget: props.widget, panel: props.panel } },
        { focusSetting: props.focusSetting ?? null, withList: props.withList });
}
</script>

<template>
    <div @click="open">
        <slot />
    </div>
</template>
