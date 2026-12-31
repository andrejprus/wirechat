<script setup lang="ts">
import { computed } from 'vue';
import { useStrings } from '../../core/strings';
import Avatar from '../../kit/Avatar.vue';
import Button from '../../kit/Button.vue';
import Glyph from '../../kit/Glyph.vue';
import Receipt from '../../kit/Receipt.vue';
import MessageAttachment from './MessageAttachment.vue';
import MessageText from './MessageText.vue';
import ReplyPreview from './ReplyPreview.vue';
import type { Id, Picture, Shown } from './types';

const props = defineProps<{
    row: Shown;
    conversation: Id;
    group: boolean;
    direct: boolean;
    solid: boolean;
    download: string;
    glyphs: Record<string, Picture>;
}>();

const emit = defineEmits<{ jump: [id: number, quote?: { text: string; offset: number }]; invite: [link: string] }>();

const t = useStrings();
const sentAt = computed(() => props.row.sentAt ? Math.floor(Date.parse(props.row.sentAt) / 1000) : null);
const labels = computed(() => ({ sent: t('receipt_sent'), delivered: t('receipt_delivered'), read: t('receipt_read') }));
const side = computed(() => props.row.mine ? 'self-end' : 'self-start');
</script>

<template>
    <div dusk="message-date-separator" data-wirechat-local-date-separator :data-wirechat-local-date="row.sentAt" :style="{ display: row.opensDay ? 'flex' : 'none' }"
        class="wc-chip sticky top-2 z-40 mx-auto mt-3 mb-2 flex h-6 w-24 py-3 items-center justify-center rounded-full px-2.5 text-center text-[11px] font-medium leading-none">{{ row.day }}</div>

    <div v-if="row.service" class="my-1 flex flex-wrap justify-center" :data-message-id="row.id" :id="`wc-message-${row.id}`">
        <div v-if="row.startsUnread" role="separator" :aria-label="t('unread')" dusk="unread-divider" data-wc-unread class="my-1 flex w-full basis-full items-center gap-3 text-xs font-medium">
            <span aria-hidden="true" class="h-px grow bg-[var(--wc-chip-mark)]"></span>
            <span class="wc-chip rounded-full px-2.5 py-0.5 text-primary-600 dark:text-primary-400">{{ t('unread') }}</span>
            <span aria-hidden="true" class="h-px grow bg-[var(--wc-chip-mark)]"></span>
        </div>
        <p v-if="row.service.text !== undefined" dusk="membership-message" class="wc-chip max-w-[85%] rounded-full px-3 py-1 text-center text-xs wrap-anywhere" dir="auto">{{ row.service.text }}</p>
        <Button v-else variant="plain" dusk="service-message" :icon="glyphs.pin" class="wc-chip max-w-[85%] cursor-pointer truncate rounded-full px-3 py-1 text-xs" @click="emit('jump', row.service.pinned!)">
            {{ row.mine ? t('you_pinned') : t('pinned_by', { name: row.service.by ?? t('user') }) }}
        </Button>
    </div>

    <div v-else class="flex gap-2" :class="{ 'mt-2.5': row.startsRun, 'flex-wrap': row.startsUnread }" :data-message-id="row.id" :id="`wc-message-${row.id}`" :data-wc-album="row.album ?? undefined">
        <div v-if="row.startsUnread" role="separator" :aria-label="t('unread')" dusk="unread-divider" data-wc-unread class="my-1 flex w-full basis-full items-center gap-3 text-xs font-medium">
            <span aria-hidden="true" class="h-px grow bg-[var(--wc-chip-mark)]"></span>
            <span class="wc-chip rounded-full px-2.5 py-0.5 text-primary-600 dark:text-primary-400">{{ t('unread') }}</span>
            <span aria-hidden="true" class="h-px grow bg-[var(--wc-chip-mark)]"></span>
        </div>

        <div v-if="!row.mine && !direct" class="shrink-0 mb-auto  -mb-2" :class="{ invisible: !row.startsRun }">
            <Avatar :src="row.sender?.avatarUrl ?? null" class="h-8 w-8" />
        </div>

        <div class="min-w-0 flex-1">
            <div class="max-w-[85%] md:max-w-[78%]  flex flex-col gap-y-2" :class="{ 'ml-auto': row.mine }">
                <p v-if="row.forwarded" dusk="forwarded-from" class="wc-chip w-fit max-w-full truncate rounded-full px-2.5 py-0.5 text-xs" :class="side">
                    {{ t('forwarded_from') }}
                    <span class="font-semibold">{{ row.forwarded.name }}</span>
                </p>

                <ReplyPreview v-if="row.reply" :row="row" :quote-glyph="glyphs.quote!" @jump="(id, quote) => emit('jump', id, quote)" />

                <div data-wc-row-body class="flex gap-1 md:gap-4 group transition-transform" :class="{ 'justify-end': row.mine }">
                    <div class="relative flex min-w-0 max-w-[95%] flex-col gap-2">
                        <span v-if="row.important" role="img" :aria-label="t('important')" :title="t('important')" dusk="important-mark"
                            class="wc-chip absolute -top-1.5 z-10 flex size-4.5 items-center justify-center rounded-full" :class="row.mine ? '-start-1.5' : '-end-1.5'">
                            <Glyph :name="glyphs.star!.name" :path="glyphs.star!.path" bare class="size-3 fill-current text-amber-600 dark:text-amber-400" />
                        </span>

                        <template v-if="row.attachment">
                            <div v-if="!row.mine && group" dusk="message-sender-name"
                                class="wc-chip w-fit max-w-60 truncate shrink-0 self-start rounded-full px-2.5 py-0.5 text-xs font-semibold leading-tight text-[var(--primary-600)] dark:text-[var(--primary-300)]"
                                :class="{ hidden: !row.startsRun }">{{ row.sender?.name ?? t('user') }}</div>
                            <MessageAttachment :row="row" :conversation="conversation" :solid="solid" :download="download" />
                        </template>

                        <p v-if="row.emoji" class="text-5xl dark:text-white">{{ row.emoji }}</p>

                        <MessageText v-if="row.text" :row="row" :conversation="conversation" :group="group" :solid="solid" :users="glyphs.users!" @invite="emit('invite', $event)" />

                        <span v-if="row.edited && !row.text" dusk="message_edited" class="wc-chip w-fit rounded-full px-2 py-0.5 text-[11px]" :class="side">{{ t('edited') }}</span>

                        <p v-if="row.needsReply" dusk="needs-reply" class="wc-chip flex w-fit items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-medium text-primary-700 dark:text-primary-300" :class="side">
                            <Glyph :name="glyphs.chat!.name" :path="glyphs.chat!.path" bare class="size-3 shrink-0" />
                            {{ t('needs_reply') }}
                        </p>

                        <fieldset v-if="row.reactions?.length" dusk="message_reactions" :aria-label="t('emoji')" class="flex min-w-0 flex-wrap gap-1" :class="{ 'justify-end': row.mine }">
                            <Button v-for="reaction in row.reactions" :key="reaction.emoji" variant="plain" :data-wc-reaction="reaction.emoji" disabled :title="reaction.names"
                                :aria-label="`${reaction.emoji} ${reaction.count} ${reaction.names}`" :aria-pressed="reaction.mine ? 'true' : 'false'"
                                class="wc-shadow inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-sm"
                                :class="reaction.mine ? 'border-primary-500 bg-primary-50 dark:bg-primary-950' : 'border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800'">
                                <span>{{ reaction.emoji }}</span>
                                <span class="text-xs text-zinc-600 dark:text-zinc-400">{{ reaction.count }}</span>
                            </Button>
                        </fieldset>
                    </div>

                    <span v-if="row.receipt && row.emoji && !row.attachment" class="wc-chip order-2 flex shrink-0 self-end rounded-full p-1">
                        <Receipt :state="row.receipt" :conversation="conversation" :sent-at="sentAt" :labels="labels" />
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
