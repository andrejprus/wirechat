<script setup lang="ts">
import { computed, useTemplateRef } from 'vue';
import { focusButton, openDrawer } from '../../../wirechat/actions';
import { useStrings } from '../../core/strings';
import type { SlotEntry } from '../../core/slots';
import Avatar from '../../kit/Avatar.vue';
import Button from '../../kit/Button.vue';
import Dropdown from '../../kit/Dropdown.vue';
import DropdownItem from '../../kit/DropdownItem.vue';
import DropdownLink from '../../kit/DropdownLink.vue';
import Glyph from '../../kit/Glyph.vue';
import HeaderButton from '../../kit/HeaderButton.vue';
import Icon from '../../kit/Icon.vue';
import PageLink from '../../kit/PageLink.vue';
import PostForm from '../../kit/PostForm.vue';
import Slot from '../../kit/Slot';
import UserStatus from '../../kit/UserStatus.vue';
import JoinRequests from './JoinRequests.vue';
import type { Header, Id, Picture } from './types';

const props = defineProps<{
    header: Header;
    conversation: Id;
    panel: string;
    viewer: string;
    glyphs: Record<string, Picture>;
    slots: SlotEntry[];
}>();

const emit = defineEmits<{ list: [event: MouseEvent]; act: [action: 'mute' | 'unmute' | 'clear' | 'delete' | 'leave' | 'lock', duration?: string] }>();

const t = useStrings();
const root = useTemplateRef<HTMLElement>('root');
const info = computed(() => props.header.group ? 'wirechat.chat.group.info' : 'wirechat.chat.info');
const title = computed(() => props.header.self ? `${props.header.title} (${t('you')})` : props.header.title);
const disappearing = computed(() => props.header.disappearing ? t('disappearing') : '');
const peerStatus = computed(() => {
    const status = props.header.peerStatus;

    return status && { emoji: status.emoji, text: status.text, left: status.ends === null ? null : Math.max(0, status.ends * 1000 - Date.now()) };
});
const slotted = computed(() => props.slots.filter(entry => entry.place === 'chat.header'));

function openInfo(event: MouseEvent) {
    focusButton(event);
    openDrawer(root.value!, 'ChatDrawer', { component: info.value, arguments: { conversation: String(props.conversation), widget: false, panel: props.panel } });
}
</script>

<template>
    <header ref="root" data-wc-topbar :data-wc-chat-header="conversation" class="w-full sticky inset-x-0 top-0 z-10 flex flex-col bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-secondary)]">
        <div class="border-b border-zinc-200/80 dark:border-zinc-700/60 flex w-full items-center px-2 py-3 gap-1 sm:px-4 sm:gap-2 md:gap-4">
            <PageLink v-if="header.chatsUrl" :href="header.chatsUrl" :aria-label="t('close_chat')" dusk="return_to_home_button_link"
                class="shrink-0 cursor-pointer rounded-full p-1 transition-colors hover:bg-zinc-100 dark:text-white dark:hover:bg-zinc-800 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 lg:hidden"
                @click="emit('list', $event)">
                <Icon name="chevron-left" class="rtl:rotate-180" />
            </PageLink>

            <section class="flex w-full min-w-0 items-center gap-1">
                <div class="min-w-0 flex-1 relative">
                    <div v-if="header.requestPending && !header.group" class="flex items-center gap-2">
                        <Avatar :disappearing="disappearing" :src="header.avatarUrl" class="h-8 w-8 lg:w-10 lg:h-10" />
                        <span class="line-clamp-2 min-w-0 flex-1 wrap-anywhere text-[15px] leading-4.5 font-semibold text-zinc-900 dark:text-white">{{ title }}</span>
                    </div>

                    <Button v-else variant="plain" data-wc-header-info :dusk="header.group ? 'show_group_info' : 'show_chat_info'"
                        class="flex w-full items-center gap-2 cursor-pointer rounded-lg outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500" @click="openInfo">
                        <span class="relative shrink-0">
                            <Avatar :disappearing="disappearing" :group="header.group" :src="header.avatarUrl" class="h-8 w-8 lg:w-10 lg:h-10" />
                            <span v-if="header.showsOnline && !header.group" class="wc-online-dot" :data-wc-online="conversation" hidden></span>
                        </span>
                        <span class="flex min-h-13 -my-2 min-w-0 flex-1 flex-col justify-center text-start">
                            <span class="line-clamp-2 w-full wrap-anywhere text-[15px] leading-4.5 font-semibold text-zinc-900 dark:text-white">
                                {{ title }}
                                <template v-if="header.verified">
                                    <Glyph :name="glyphs.shield!.name" :path="glyphs.shield!.path" bare class="inline size-4 text-primary-600 dark:text-primary-400" />
                                    <span class="sr-only">{{ t('verified') }}</span>
                                </template>
                            </span>
                            <span v-if="header.statusLine" class="wc-status-line block h-4 min-w-0 overflow-hidden text-start text-xs font-normal leading-4 text-zinc-500 dark:text-zinc-400">
                                <span v-if="header.statusLine.typing" class="wc-typing" :data-wc-typing="conversation" :data-wc-group="header.group ? 1 : 0" hidden></span>
                                <span v-if="header.statusLine.memberCount !== null" class="wc-member-count">{{ header.statusLine.memberCount }}</span>
                                <span v-if="header.statusLine.presence" class="wc-status" :class="{ 'wc-status-person': !header.group }" :data-wc-status="conversation"></span>
                            </span>
                            <UserStatus v-if="peerStatus" :status="peerStatus" class="text-xs leading-4" />
                        </span>
                    </Button>
                </div>

                <div class="ms-auto flex shrink-0 items-center gap-1">
                    <HeaderButton v-if="header.muted" dusk="chat-muted-button" :aria-label="`${t('muted')}. ${t('unmute')}`" :title="`${t('muted')}. ${t('unmute')}`" @click="emit('act', 'unmute')">
                        <Icon name="bell-slash" />
                    </HeaderButton>
                    <HeaderButton v-if="header.lockable" dusk="chat-lock-now" :aria-label="t('lock_now')" :title="t('lock_now')" @click="emit('act', 'lock')">
                        <Glyph :name="glyphs.lock!.name" :path="glyphs.lock!.path" bare class="size-5" stroke="1.9" />
                    </HeaderButton>

                    <div v-if="!header.menu" class="wc-single-action">
                        <PageLink v-if="header.chatsUrl" :href="header.chatsUrl" dusk="chat-close-button" :aria-label="t('close_chat')" :title="t('close_chat')" @click="emit('list', $event)">
                            <Glyph :name="glyphs.x!.name" :path="glyphs.x!.path" />
                        </PageLink>
                    </div>
                    <Dropdown v-else class="w-48">
                        <template #trigger="{ open }">
                            <HeaderButton :aria-label="t('chat_options')" :aria-expanded="open ? 'true' : 'false'">
                                <Icon name="ellipsis-vertical" class="dark:text-inherit!" />
                            </HeaderButton>
                        </template>
                        <template #content>
                            <DropdownItem v-if="header.group || !header.requestPending" @click="openInfo">
                                <Glyph :name="glyphs.info!.name" :path="glyphs.info!.path" />
                                {{ header.group ? t('group_info') : t('chat_info') }}
                            </DropdownItem>

                            <PostForm v-if="header.secretStartUrl" :action="header.secretStartUrl">
                                <Button variant="plain" type="submit" class="wc-dropdown-item">
                                    <Glyph :name="glyphs.lock!.name" :path="glyphs.lock!.path" />
                                    {{ t('secret') }}
                                </Button>
                            </PostForm>

                            <DropdownItem v-if="header.canMute && header.muted" dusk="unmute-chat-action" @click="emit('act', 'unmute')">
                                <Glyph :name="glyphs.bell!.name" :path="glyphs.bell!.path" />
                                {{ t('unmute') }}
                            </DropdownItem>
                            <template v-else-if="header.canMute">
                                <p class="px-2 pt-2 text-xs font-semibold text-zinc-500 dark:text-zinc-400">{{ t('mute_chat') }}</p>
                                <p v-if="header.group" class="px-2 text-xs text-zinc-500 dark:text-zinc-400">{{ t('mute_mentions') }}</p>
                                <DropdownItem v-for="duration in header.muteDurations" :key="duration" :dusk="`mute-chat-${duration}`" @click="emit('act', 'mute', duration)">
                                    <Glyph :name="glyphs['bell-off']!.name" :path="glyphs['bell-off']!.path" />
                                    {{ t(`mute_${duration}`) }}
                                </DropdownItem>
                            </template>

                            <DropdownLink v-if="header.chatsUrl" :href="header.chatsUrl" class="shrink-0" @click="emit('list', $event)">
                                <Glyph :name="glyphs.x!.name" :path="glyphs.x!.path" />
                                {{ t('close_chat') }}
                            </DropdownLink>

                            <DropdownItem v-if="header.clearable" dusk="clear-chat-action" data-wc-danger @click="emit('act', 'clear')">
                                <Glyph :name="glyphs.broom!.name" :path="glyphs.broom!.path" />
                                {{ t('clear_chat') }}
                            </DropdownItem>
                            <DropdownItem v-if="header.deletable" dusk="delete-chat-action" data-wc-danger class="text-red-700 dark:text-red-400" @click="emit('act', 'delete')">
                                <Glyph :name="glyphs.trash!.name" :path="glyphs.trash!.path" />
                                {{ t('delete_chat') }}
                            </DropdownItem>
                            <DropdownItem v-if="header.leavable" data-wc-danger class="text-red-700 dark:text-gray-400" @click="emit('act', 'leave')">
                                <Glyph :name="glyphs.logout!.name" :path="glyphs.logout!.path" mirror />
                                {{ t('exit_group') }}
                            </DropdownItem>
                        </template>
                    </Dropdown>

                    <div v-for="entry in slotted" :key="entry.component" data-wc-account>
                        <Slot :name="entry.component" :data="entry.data" />
                    </div>
                </div>
            </section>
        </div>

        <JoinRequests v-if="header.joinRequests" :requests="header.joinRequests" :conversation="conversation" :panel="panel" :viewer="viewer" />

        <p v-if="header.announcement !== null" class="flex items-start gap-2 border-b border-zinc-200/80 px-4 py-2 text-sm dark:border-zinc-700/60 dark:text-white">
            <Glyph :name="glyphs.megaphone!.name" :path="glyphs.megaphone!.path" bare class="mt-0.5 size-4 shrink-0" />
            <span class="sr-only">{{ t('announcement') }}</span>
            <span class="min-w-0 wrap-anywhere" dir="auto">{{ header.announcement }}</span>
        </p>
    </header>
</template>
