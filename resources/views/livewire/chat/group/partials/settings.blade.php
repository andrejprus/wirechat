{{-- Members and whatever this person may manage, as one list of rows. --}}
<x-wirechat::info.card>
    <x-wirechat::actions.open-modal component="wirechat.chat.group.members.list"
        conversation="{{ $conversation?->id }}" widget="{{ $this->isWidget() }}" :panel="$this->panel">
        <x-wirechat::info.row dusk="info-members">
            <x-wirechat::icons.user-group class="size-5! shrink-0" />
            <span class="min-w-0 flex-1 truncate">{{ __('wirechat::chat.group.info.labels.members') }}</span>
            <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ $totalParticipants }}</span>
        </x-wirechat::info.row>
    </x-wirechat::actions.open-modal>

    @if ($canAddMembers)
        <x-wirechat::actions.open-modal component="wirechat.chat.group.members.add"
            conversation="{{ $conversation?->id }}" widget="{{ $this->isWidget() }}" :panel="$this->panel">
            <x-wirechat::info.row @dusk="open_add_members_modal_button">
                <x-wirechat::icons.user-add class="size-5 shrink-0" />
                <span class="min-w-0 truncate">{{ __('wirechat::chat.group.info.actions.add_members.label') }}</span>
            </x-wirechat::info.row>
        </x-wirechat::actions.open-modal>
    @endif

    @if ($canUseInviteLinks)
        <x-wirechat::actions.open-chat-drawer component="wirechat.chat.group.links.links"
            conversation="{{ $conversation?->id }}" widget="{{ $this->isWidget() }}" :panel="$this->panel">
            <x-wirechat::info.row>
                <x-wirechat::icons.link class="size-5 shrink-0" />
                <span class="min-w-0 truncate">{{ __('wirechat::chat.group.info.actions.invite_via_link.label') }}</span>
            </x-wirechat::info.row>
        </x-wirechat::actions.open-chat-drawer>
    @endif

    @if ($canManageJoinRequests)
        <x-wirechat::actions.open-chat-drawer component="wirechat.chat.group.join.requests"
            conversation="{{ $conversation?->id }}" widget="{{ $this->isWidget() }}" :panel="$this->panel">
            <x-wirechat::info.row>
                <x-wirechat::icons.user-clock class="size-5 shrink-0" />
                <span class="min-w-0 flex-1 truncate">{{ __('wirechat::chat.group.join.requests.heading.label') }}</span>
                <span dusk="group_info_join_requests_count" class="wc-gradient inline-flex min-w-8 items-center justify-center rounded-full bg-[var(--primary-600)] px-2 py-0.5 text-xs font-semibold text-white">{{ $pendingJoinRequestsCount }}</span>
            </x-wirechat::info.row>
        </x-wirechat::actions.open-chat-drawer>
    @endif

    @if ($canManagePermissions)
        <x-wirechat::actions.open-chat-drawer component="wirechat.chat.group.permissions"
            conversation="{{ $conversation?->id }}" :panel="$this->panel" :widget="$this->isWidget()">
            <x-wirechat::info.row>
                <x-wirechat::icons.cog-6-tooth class="size-5 shrink-0" />
                <span class="min-w-0 truncate">{{ __('wirechat::chat.group.info.actions.group_permissions.label') }}</span>
            </x-wirechat::info.row>
        </x-wirechat::actions.open-chat-drawer>
    @endif
</x-wirechat::info.card>
