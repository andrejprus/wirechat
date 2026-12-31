<script setup lang="ts">
import DropdownItem from '../../kit/DropdownItem.vue';
import Glyph from '../../kit/Glyph.vue';
import Icon from '../../kit/Icon.vue';
import OpenChatsDrawer from '../../kit/OpenChatsDrawer.vue';
import OpenWindow from '../../kit/OpenWindow.vue';
import { useStrings } from '../../core/strings';
import type { Header } from './list';

defineProps<{ header: Header; panel: string; glyphs: Record<string, { name: string; path: string }> }>();

const t = useStrings();
</script>

<template>
    <OpenChatsDrawer v-if="header.settings" component="wirechat.chats.settings" :panel="panel">
        <DropdownItem id="open-settings-drawer-button" dusk="open-settings-drawer-button">
            <Icon name="cog-6-tooth" class="size-4 sm:size-4" />
            <span>{{ t('settings') }}</span>
        </DropdownItem>
    </OpenChatsDrawer>

    <OpenChatsDrawer v-if="header.requests" component="wirechat.chats.requests" :panel="panel">
        <DropdownItem id="open-requests-drawer-button">
            <Icon name="user" class="size-4 sm:size-4" />
            <span>{{ t('requests_open') }}</span>
            <span v-if="header.pendingRequests > 0" class="inline-flex min-w-5 items-center justify-center rounded-full bg-zinc-900 px-1.5 py-0.5 text-xs font-semibold text-white dark:bg-zinc-100 dark:text-zinc-900">
                {{ header.pendingRequests }}
            </span>
        </DropdownItem>
    </OpenChatsDrawer>

    <OpenChatsDrawer v-if="header.contactLists" component="wirechat.chats.lists" :panel="panel">
        <DropdownItem id="open-contact-lists-button" dusk="open-contact-lists-button">
            <Glyph :name="glyphs.list!.name" :path="glyphs.list!.path" />
            <span>{{ t('lists') }}</span>
        </DropdownItem>
    </OpenChatsDrawer>

    <OpenWindow v-if="header.createGroups" component="wirechat.new.group" :panel="panel">
        <DropdownItem id="open-new-group-modal-button" dusk="open_new_group_modal_button_in_header">
            <Icon name="users-plus" class="size-4 sm:size-4" />
            <span>{{ t('new_group') }}</span>
        </DropdownItem>
    </OpenWindow>
</template>
