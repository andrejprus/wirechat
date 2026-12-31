<script setup lang="ts">
import {
    Button, Dropdown, DropdownItem, DropdownLink, Glyph, Icon, OpenChatsDrawer, SettingsIcon, SignOutForm, UiError,
    UserStatus, client, on, recall, remember, useScreen,
} from '#wirechat/ui';
import { onBeforeUnmount, shallowRef } from 'vue';
import ViewerPhoto from './ViewerPhoto.vue';

interface Menu {
    menu: true;
    name: string;
    username: string | null;
    email: string | null;
    admin: string | null;
    settings: boolean;
    editor: boolean;
    hasStatuses: boolean;
    status: { emoji: string | null; text: string; left: number | null } | null;
    smile: { name: string; path: string };
}

type Shown = (Menu | { menu: false }) & {
    avatar: string | null;
    presence: boolean;
    logout: string;
    strings: Record<string, string>;
};

const props = defineProps<{ data: { base: string } }>();

const { element, source } = useScreen();
const { panel, viewer } = source!;
const holder = { panel, viewer };
const api = client({ base: props.data.base, panel, viewer, element });

const shown = shallowRef<Shown | null>(recall<Shown>(holder, 'account-menu') ?? null);
let reading: AbortController | undefined;

async function read(background = false) {
    reading?.abort();
    const { signal } = reading = new AbortController();
    try {
        const reply = await api.get<Shown>('/account-menu', { signal, background });
        shown.value = reply;
        remember(holder, 'account-menu', reply);
    } catch (error) {
        if (!(error instanceof UiError) && (error as Error).name !== 'AbortError') throw error;
    }
}

const reread = () => void read(true);
const stop = on('wc-profile-updated', reread);
onBeforeUnmount(() => {
    stop();
    reading?.abort();
});

void read();
</script>

<template>
    <div dusk="signed-in-account" class="flex shrink-0 items-center gap-1">
        <template v-if="shown">
            <Dropdown v-if="shown.menu" class="w-64!">
                <template #trigger="{ open }">
                    <Button variant="plain" dusk="signed-in-account-menu" :aria-expanded="open ? 'true' : 'false'"
                        :aria-label="`${shown.strings.signedInAs} ${shown.name}`" :title="shown.name"
                        class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full outline-hidden transition-colors hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-zinc-800">
                        <ViewerPhoto :avatar="shown.avatar" :presence="shown.presence" :online="shown.strings.online ?? ''" />
                    </Button>
                </template>
                <template #content>
                    <div class="mb-1 border-b border-zinc-200 px-2 pt-1 pb-2 dark:border-zinc-700" data-wc-menu-keep>
                        <p class="truncate text-sm font-semibold text-zinc-900 dark:text-white" dir="auto" :title="shown.name">{{ shown.name }}</p>
                        <p v-if="shown.username" class="truncate text-xs text-zinc-600 dark:text-zinc-400" dir="ltr">{{ shown.username }}</p>
                        <p v-if="shown.email" class="truncate text-xs text-zinc-600 dark:text-zinc-400" dir="ltr" :title="shown.email">{{ shown.email }}</p>
                    </div>
                    <OpenChatsDrawer v-if="shown.hasStatuses" component="wirechat.chats.status" :panel="panel" @wc-status-ended="reread">
                        <DropdownItem dusk="signed-in-account-status">
                            <Glyph v-if="!shown.status?.emoji" :name="shown.smile.name" :path="shown.smile.path" bare class="size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                            <UserStatus v-if="shown.status" :status="shown.status" />
                            <template v-else>{{ shown.strings.setStatus }}</template>
                        </DropdownItem>
                    </OpenChatsDrawer>
                    <template v-if="shown.settings">
                        <OpenChatsDrawer v-if="shown.editor" component="app.settings.profile" :panel="panel" with-list>
                            <DropdownItem dusk="signed-in-account-profile">
                                <SettingsIcon name="edit" class="size-4!" />
                                {{ shown.strings.editProfile }}
                            </DropdownItem>
                        </OpenChatsDrawer>
                        <OpenChatsDrawer component="wirechat.chats.settings" :panel="panel">
                            <DropdownItem dusk="signed-in-account-settings">
                                <Icon name="cog-6-tooth" class="size-4 sm:size-4" />
                                {{ shown.strings.settings }}
                            </DropdownItem>
                        </OpenChatsDrawer>
                        <OpenChatsDrawer component="app.settings.chat-appearance" :panel="panel" with-list>
                            <DropdownItem dusk="signed-in-account-appearance">
                                <SettingsIcon name="appearance" class="size-4!" />
                                {{ shown.strings.appearance }}
                            </DropdownItem>
                        </OpenChatsDrawer>
                        <OpenChatsDrawer component="app.settings.language" :panel="panel" with-list>
                            <DropdownItem dusk="signed-in-account-language">
                                <SettingsIcon name="language" class="size-4!" />
                                {{ shown.strings.language }}
                            </DropdownItem>
                        </OpenChatsDrawer>
                    </template>
                    <DropdownLink v-if="shown.admin" :href="shown.admin" dusk="admin-link">
                        <SettingsIcon name="shield" class="size-4!" />
                        {{ shown.strings.admin }}
                    </DropdownLink>
                    <SignOutForm :action="shown.logout" class="mt-1 border-t border-zinc-200 pt-1 dark:border-zinc-700">
                        <Button variant="plain" type="submit" dusk="signed-in-account-logout" class="wc-dropdown-item text-red-600! dark:text-red-400!">
                            <SettingsIcon name="logout" class="size-4!" />
                            {{ shown.strings.logout }}
                        </Button>
                    </SignOutForm>
                </template>
            </Dropdown>
            <template v-else>
                <ViewerPhoto :avatar="shown.avatar" :presence="shown.presence" :online="shown.strings.online ?? ''" />
                <SignOutForm :action="shown.logout">
                    <Button variant="icon" type="submit" dusk="signed-in-account-logout" :aria-label="shown.strings.logout" :title="shown.strings.logout">
                        <SettingsIcon name="logout" />
                    </Button>
                </SignOutForm>
            </template>
        </template>
    </div>
</template>
