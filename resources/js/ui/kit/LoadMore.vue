<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue';
import { watchEnd } from '../../wirechat/auto-load';
import Skeleton from './Skeleton.vue';

const props = defineProps<{
    /** Changes with every page that brought something. */
    progress: string;
    /** Asks for the page; false where it did not. */
    ask: () => unknown;
}>();

const end = useTemplateRef<HTMLElement>('end');
const loading = ref(false);
let watched: ReturnType<typeof watchEnd> | undefined;

onMounted(() => {
    watched = watchEnd(end.value!, () => props.ask(), (busy) => { loading.value = busy; });
});
onBeforeUnmount(() => watched?.stop());

// For the list, once another request of it is done.
defineExpose({ look: () => watched?.look() });
</script>

<template>
    <div ref="end" :data-wc-progress="progress" class="flex min-h-8 w-full items-center justify-center py-1">
        <div class="w-full" :class="{ invisible: !loading }">
            <div class="flex h-5 items-center"><Skeleton shape="line" :count="1" /></div>
        </div>
    </div>
</template>
