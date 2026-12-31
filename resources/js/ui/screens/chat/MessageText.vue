<script setup lang="ts">
import { computed, ref } from 'vue';
import { useStrings } from '../../core/strings';
import Avatar from '../../kit/Avatar.vue';
import Button from '../../kit/Button.vue';
import PageLink from '../../kit/PageLink.vue';
import Receipt from '../../kit/Receipt.vue';
import type { Id, Picture, Shown } from './types';

const props = defineProps<{
    row: Shown;
    conversation: Id;
    group: boolean;
    solid: boolean;
    users: Picture;
}>();

const emit = defineEmits<{ invite: [link: string] }>();

const t = useStrings();
const open = ref(false);
const text = computed(() => props.row.text!);
const mine = computed(() => props.row.mine);
const onSolid = computed(() => mine.value && props.solid);
const named = computed(() => !mine.value && props.group);
const split = computed(() => text.value.split && { part: text.value.split.part, total: text.value.split.of });
const sentAt = computed(() => props.row.sentAt ? Math.floor(Date.parse(props.row.sentAt) / 1000) : null);
const labels = computed(() => ({ sent: t('receipt_sent'), delivered: t('receipt_delivered'), read: t('receipt_read') }));
const linkClass = computed(() => onSolid.value ? 'text-white/90' : 'dark:text-white');
</script>

<template>
    <div class="wc-shadow flex max-w-fit flex-col rounded-[1.25rem] px-3 py-2 text-[15px]" :class="[
        mine ? 'wc-primary-tone-bg font-normal' : 'font-[420] text-black bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-secondary)] dark:text-white',
        { 'rounded-tr-md': text.sameAsPrevious && mine, 'rounded-br-md': text.sameAsNext && mine, 'rounded-tl-md': text.sameAsPrevious && !mine, 'rounded-bl-md': text.sameAsNext && !mine },
    ]">
        <div v-if="named" dusk="message-sender-name"
            class="max-w-60 truncate shrink-0 text-xs font-normal leading-tight text-[var(--primary-600)] dark:text-[var(--primary-400)]"
            :class="{ hidden: text.sameAsPrevious }">{{ text.senderName }}</div>

        <div v-if="text.invite" class="-mx-1.5" :class="{ 'mt-1.5': named && !text.sameAsPrevious }">
            <div dusk="group-invite-preview" class="mx-auto mb-2 w-full max-w-full overflow-hidden rounded-lg text-start" :class="[
                named && !text.sameAsPrevious ? '' : '-mt-1.5',
                onSolid ? 'bg-black/10 text-white dark:text-white' : mine ? 'bg-white/50 text-black dark:bg-[color-mix(in_srgb,var(--primary-300)_40%,transparent)] dark:text-white' : 'bg-zinc-200/70 text-zinc-900 dark:bg-zinc-700/70 dark:text-white',
            ]">
                <div class="flex flex-row items-start gap-3 px-4 py-3">
                    <Avatar group :src="text.invite.coverUrl" class="size-12 shrink-0" />
                    <div class="min-w-0 flex-1 text-start" :class="onSolid ? 'text-white' : mine ? 'text-black dark:text-white' : 'text-zinc-800 dark:text-zinc-200'">
                        <p class="truncate text-sm font-semibold leading-5">{{ text.invite.name }}</p>
                        <p class="mt-0.5 text-xs leading-4 opacity-80">{{ t('invite_type') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div :class="{ 'wc-clamp': text.folds }" :data-open="text.folds ? (open ? 'true' : 'false') : undefined">
            <pre dusk="message-text" data-wc-text class="wc-message-text [font-family:inherit] whitespace-pre-wrap tracking-normal wrap-anywhere font-normal text-base dark:text-white lg:tracking-normal"><template v-for="(segment, index) in text.segments" :key="index"><Button v-if="segment.invite" variant="plain" dusk="message-invite-action" data-invite-link="true" class="inline cursor-pointer appearance-none border-0 bg-transparent p-0 text-left font-[inherit] underline tracking-normal wrap-anywhere text-base lg:tracking-normal" :class="linkClass" @click="emit('invite', segment.invite)">{{ segment.text }}</Button><PageLink v-else-if="segment.href" dusk="message-link" target="_blank" rel="noopener noreferrer nofollow" class="underline tracking-normal wrap-anywhere text-base lg:tracking-normal" :class="linkClass" :href="segment.href">{{ segment.text }}</PageLink><span v-else-if="segment.mention" data-wc-mention class="font-semibold" :class="[onSolid ? 'text-white' : 'text-[var(--primary-700)] dark:text-[var(--primary-300)]', { 'rounded bg-amber-200/70 px-0.5 dark:bg-amber-400/25': segment.mention.own }]">{{ segment.text }}</span><template v-else>{{ segment.text }}</template></template></pre>
            <Button v-if="text.folds" variant="plain" dusk="message-fold" data-wc-unfolds :aria-expanded="open" class="wc-clamp-toggle" @click="open = !open">
                <span>{{ open ? t('show_less') : t('show_more') }}</span>
            </Button>
        </div>

        <span class="ml-auto text-[11px] flex items-center justify-end gap-1"
            :class="!mine ? 'text-gray-700 dark:text-gray-300' : solid ? 'text-white/90' : 'text-zinc-700 dark:text-white/90'">
            <span v-if="split" dusk="message_part" :title="t('split_part_title', split)">{{ t('split_part', split) }}</span>
            <span v-if="row.edited" dusk="message_edited">{{ t('edited') }}</span>
            <span :data-wirechat-timestamp="row.sentAt">{{ row.clock }}</span>
            <Receipt v-if="row.receipt" :state="row.receipt" :conversation="conversation" :sent-at="sentAt" :labels="labels" :class="{ 'wc-receipt-solid': solid }" />
        </span>

        <Button v-if="text.invite" variant="plain" dusk="group-invite-action" :icon="users" data-invite-link="true"
            class="mt-2 -mx-3 -mb-1 block border-t px-4 py-2 text-center text-sm font-semibold transition hover:underline"
            :class="onSolid ? 'border-white/20 text-white/90' : mine ? 'border-zinc-900/10 text-zinc-800 dark:border-white/20 dark:text-white/90' : 'border-[var(--wc-light-border)] text-[var(--primary-600)] dark:border-[var(--wc-dark-border)] dark:text-[var(--primary-300)]'"
            @click="emit('invite', text.invite.link)">
            {{ t('view_group') }}
        </Button>
    </div>
</template>
