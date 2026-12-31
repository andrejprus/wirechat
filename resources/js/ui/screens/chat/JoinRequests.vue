<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, useTemplateRef, watch } from 'vue';
import { focusButton, openDrawer } from '../../../wirechat/actions';
import { wirechatJoinRequests } from '../../../wirechat/groups';
import { useStrings } from '../../core/strings';
import Button from '../../kit/Button.vue';
import Icon from '../../kit/Icon.vue';
import type { Header, Id } from './types';

const props = defineProps<{
    requests: NonNullable<Header['joinRequests']>;
    conversation: Id;
    panel: string;
    viewer: string;
}>();

const t = useStrings();
const root = useTemplateRef<HTMLElement>('root');
const banner = reactive(Object.assign(wirechatJoinRequests({
    key: `wirechat.join-requests-banner.${props.panel}.${props.viewer}.${props.conversation}`,
    conversationId: props.conversation,
    pendingCount: props.requests.count,
    summary: props.requests.summary ?? '',
    latestRequestId: props.requests.latestId,
}), { $wire: { panel: props.panel, wirechatViewer: props.viewer } }));
const shown = computed(() => banner.pendingCount > 0 && !banner.joinRequestsBannerDismissed);

function update(event: Event) {
    banner.handleBannerUpdate((event as CustomEvent).detail);
}

watch(() => props.requests, ({ count, summary, latestId }) => {
    banner.handleBannerUpdate({ conversationId: props.conversation, count, summary: summary ?? '', latestRequestId: latestId });
});

function review(event: MouseEvent) {
    focusButton(event);
    openDrawer(root.value!, 'ChatDrawer', {
        component: 'wirechat.chat.group.join.requests',
        arguments: { conversation: String(props.conversation), widget: false, panel: props.panel },
    });
}

onMounted(() => {
    banner.init();
    window.addEventListener('wirechat-join-requests-banner-updated', update);
});
onBeforeUnmount(() => window.removeEventListener('wirechat-join-requests-banner-updated', update));
</script>

<template>
    <div ref="root">
        <div v-show="shown" class="border-zinc-100 bg-zinc-50 px-2 py-3 shadow-sm dark:border-zinc-700 dark:bg-zinc-800/60 lg:px-4">
            <div class="mx-auto flex w-full items-center justify-between gap-3 rounded-2xl px-1 text-sm">
                <div class="min-w-0 flex-1">
                    <Button variant="plain" class="block w-full text-left" @click="review">
                        <div class="flex items-center gap-2">
                            <Icon name="user-clock" class="ml-1 size-5 dark:text-zinc-300" />
                            <span class="font-bold text-[var(--primary-600)] dark:text-[var(--primary-400)]">{{ t('review_requests') }}</span>
                            <span class="font-medium text-[var(--primary-600)] dark:text-[var(--primary-400)]">{{ banner.pendingCount }}</span>
                            <span class="truncate font-medium text-gray-700 dark:text-white/80">{{ banner.summary }}</span>
                        </div>
                    </Button>
                </div>
                <Button variant="plain" :aria-label="t('dismiss_banner')"
                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-full text-zinc-500 transition hover:bg-zinc-200/70 hover:text-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-700/70 dark:hover:text-white"
                    @click.stop="banner.dismissBanner()">
                    <Icon name="x" class="size-4" />
                </Button>
            </div>
        </div>
    </div>
</template>
