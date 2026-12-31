<script setup lang="ts">
import { computed } from 'vue';
import Avatar from '../../kit/Avatar.vue';
import Glyph from '../../kit/Glyph.vue';
import Icon from '../../kit/Icon.vue';
import PageLink from '../../kit/PageLink.vue';
import Receipt from '../../kit/Receipt.vue';
import UserStatus from '../../kit/UserStatus.vue';
import { useStrings } from '../../core/strings';
import type { Row } from './list';

const props = defineProps<{
    row: Row;
    selected: boolean;
    indicator: boolean;
    glyphs: Record<string, { name: string; path: string }>;
}>();

const emit = defineEmits<{ choose: [event: MouseEvent | KeyboardEvent] }>();

const t = useStrings();

const strong = computed(() => props.row.unread !== null && !props.row.unread.mine);
const receipts = computed(() => ({ sent: t('receipt_sent'), delivered: t('receipt_delivered'), read: t('receipt_read') }));

function press(event: KeyboardEvent) {
    if (props.row.url) return;
    if (event.key === ' ') event.preventDefault();
    emit('choose', event);
}
</script>

<template>
    <li :id="`conversation-${row.id}`" :data-show-unread-status="row.unread ? '1' : '0'">
        <PageLink :data-wc-chat="row.id" :href="row.url ?? undefined" :tabindex="row.url ? undefined : '0'" :role="row.url ? undefined : 'button'"
            :dusk="row.url ? undefined : 'openChatWidgetButton'" :data-internal-chat-action="row.url ? undefined : 'true'"
            class="flex items-center gap-3 px-2 py-2.5 dark:hover:bg-[var(--wc-dark-secondary)]/60 hover:bg-[var(--wc-light-secondary)]/60 rounded-2xl transition-colors duration-150 relative w-full cursor-pointer outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500"
            :class="selected && 'wc-gradient-selected dark:bg-[var(--wc-dark-secondary)] bg-[var(--wc-light-secondary)]'"
            @click="emit('choose', $event)" @keydown.enter="press" @keydown.space="press">
            <div class="relative shrink-0">
                <Avatar :src="row.avatarUrl" :group="row.group" :disappearing="row.disappearing ? t('disappearing') : ''" class="w-12 h-12" />
                <span v-if="row.online" class="wc-online-dot" :data-wc-online="row.id" hidden></span>
            </div>

            <div class="flex min-w-0 flex-1 items-center gap-2">
                <div class="relative min-w-0 flex-1 overflow-hidden leading-5">
                    <div class="flex gap-1 mb-0.5 w-full items-center">
                        <span class="truncate text-[15px] font-semibold text-zinc-900 dark:text-zinc-50">{{ row.title }}</span>
                        <span v-if="row.self" class="text-[15px] font-medium dark:text-white">({{ t('you') }})</span>
                        <span v-if="row.secret" role="img" :aria-label="t('secret')" :title="t('secret')" class="shrink-0 text-primary-600 dark:text-primary-400"><Glyph :name="glyphs.lock!.name" :path="glyphs.lock!.path" bare class="size-3.5" /></span>
                        <span v-if="row.locked" dusk="chat-locked" role="img" :aria-label="t('locked')" :title="t('locked')" class="shrink-0 text-zinc-500 dark:text-zinc-400"><Glyph :name="glyphs.lock!.name" :path="glyphs.lock!.path" bare class="size-3.5" /></span>
                        <span v-if="row.muted" dusk="chat-muted" role="img" :aria-label="t('muted')" :title="t('muted')" class="shrink-0 text-zinc-500 dark:text-zinc-400"><Icon name="bell-slash" class="size-3.5" /></span>
                        <span v-if="row.owesReply" dusk="chat-owes-reply" role="img" :aria-label="t('owes_reply')" :title="t('owes_reply')" class="shrink-0 text-primary-600 dark:text-primary-400"><Glyph :name="glyphs.chat!.name" :path="glyphs.chat!.path" bare class="size-3.5" /></span>
                    </div>

                    <UserStatus v-if="row.status" :status="row.status" class="text-xs" />

                    <span v-if="row.waiting" dusk="chat-waiting" class="block truncate text-xs font-semibold text-primary-600 dark:text-primary-400">{{ t('waiting') }}</span>

                    <span v-if="row.typing" class="wc-typing block truncate text-[13px]" :data-wc-typing="row.id" :data-wc-group="row.group ? 1 : 0" hidden></span>

                    <span v-if="!row.locked" class="wc-draft block truncate text-[13px] text-red-600 dark:text-red-400" :data-wc-draft="row.id" hidden></span>

                    <div v-if="row.line" class="flex gap-x-1.5 items-baseline">
                        <span v-if="row.line.prefix === 'you'" class="shrink-0 text-[13px] text-zinc-600 dark:text-zinc-400">{{ t('you') }}:</span>
                        <span v-else-if="row.line.prefix === 'sender'" class="max-w-28 shrink-0 truncate text-[13px] text-zinc-600 dark:text-zinc-400">{{ row.line.sender }}:</span>

                        <p dusk="messagePreviewBody" class="min-w-0 truncate text-[13px]"
                            :class="strong ? 'font-semibold text-black dark:text-white' : 'font-normal text-gray-600 dark:text-zinc-400'">{{ row.line.text }}</p>

                        <Receipt v-if="row.line.receipt" :key="row.line.sentAt ?? 0" :state="row.line.receipt" :conversation="row.id" :sent-at="row.line.sentAt" :labels="receipts" class="ml-auto self-center" />

                        <span dusk="messagePreviewTime" class="pl-1 text-xs shrink-0 tabular-nums"
                            :class="[{ 'ml-auto': !row.line.receipt }, strong ? 'font-medium text-gray-800 dark:text-zinc-100' : 'font-normal text-gray-600 dark:text-zinc-400']">{{ row.line.time }}</span>
                    </div>
                </div>

                <div class="flex shrink-0 justify-end" :class="{ 'min-w-2.5': indicator }">
                    <template v-if="row.unread">
                        <div v-if="row.unread.count !== null" v-show="!selected" dusk="unreadMessagesCount" class="flex shrink-0 flex-col items-end text-center">
                            <span class="sr-only">{{ t('unread_count') }}</span>
                            <span class="wc-gradient inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-(--wc-primary-600) px-1.5 text-[11px] font-semibold leading-none tabular-nums text-white">{{ row.unread.count }}</span>
                        </div>
                        <div v-else v-show="!selected" dusk="unreadMessagesDot" class="flex shrink-0 items-center">
                            <span dusk="unreadDotItem" class="sr-only">{{ t('unread_dot') }}</span>
                            <Icon name="unread-dot" class="bi bi-dot size-2.5 text-wc-brand" />
                        </div>
                    </template>
                </div>
            </div>
        </PageLink>
    </li>
</template>
