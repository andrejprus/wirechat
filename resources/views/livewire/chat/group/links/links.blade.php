<div class="min-h-screen w-full bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] text-gray-900 dark:text-white">
    <section class="sticky top-0 z-10 flex items-center gap-3 border-b border-zinc-200 dark:border-zinc-700 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] px-4 py-3">
        <button type="button" aria-label="{{ __('wirechat::chat.accessibility.close') }}" wire:click="$dispatch('closeChatDrawer')" class="cursor-pointer rounded-full p-1.5 transition-colors hover:bg-zinc-100 dark:hover:bg-zinc-800 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
            <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
        <h3 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="text-[15px] font-semibold">{{ __('wirechat::chat.group.invite_link.heading.label') }}</h3>
    </section>

    <section class="mx-auto flex max-w-3xl flex-col gap-6 px-5 py-8 sm:px-8">
        <div class="space-y-3 text-center">
            <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-secondary)]">
                <x-wirechat::icons.link class="size-7" />
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('wirechat::chat.group.invite_link.labels.description') }}</p>
        </div>

        @if ($primaryInviteUrl)
            <x-wirechat::section
                :title="__('wirechat::chat.group.invite_link.labels.primary_link')"
                class="dark:border-zinc-700 b p-5"
            >
            <div class="rounded-xl border border-dashed border-zinc-200 dark:border-zinc-700 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] p-3">
                <div class="flex items-center gap-3">
                    <div class="min-w-0 flex-1 rounded-xl bg-[var(--wc-light-secondary)] px-4 py-3 text-sm break-all dark:bg-[var(--wc-dark-secondary)]">{{ $primaryInviteUrl }}</div>

                    @if ($canManageInvites)
                        <x-wirechat::actions.open-modal
                            component="wirechat.chat.group.links.show"
                            :conversation="$conversation->id"
                            :panel="$this->panel"
                            :arguments="['invite' => $primaryInvite->id]"
                        >
                            <button type="button" aria-label="{{ __('wirechat::chat.accessibility.link_options') }}"
                                class="flex h-11 w-11 items-center justify-center rounded-full bg-[var(--wc-light-secondary)] text-gray-500 transition hover:text-[var(--wc-brand-primary)] dark:bg-[var(--wc-dark-secondary)] dark:text-gray-300">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24" class="h-5 w-5">
                                    <path d="M12 7a1.75 1.75 0 1 0 0-3.5A1.75 1.75 0 0 0 12 7Zm0 7a1.75 1.75 0 1 0 0-3.5A1.75 1.75 0 0 0 12 14Zm0 7a1.75 1.75 0 1 0 0-3.5A1.75 1.75 0 0 0 12 21Z" />
                                </svg>
                            </button>
                        </x-wirechat::actions.open-modal>
                    @endif
                </div>

                <div class="mt-3 flex flex-wrap gap-3 whitespace-nowrap [&>*]:grow">
                    <x-wirechat::actions.copy
                        :value="$primaryInviteUrl"
                        :success-message="__('wirechat::chat.group.invite_link.messages.copied_success')"
                        :prompt-message="__('wirechat::chat.group.invite_link.messages.copy_prompt')"
                        class="w-full"
                    >
                        <x-wirechat::button full-width class="gap-2">
                            {{ __('wirechat::chat.group.invite_link.actions.copy_link.label') }}
                            <x-wirechat::icons.clipboard-document class="size-4" />
                        </x-wirechat::button>
                    </x-wirechat::actions.copy>

                    @if ($canSendLink)
                        <x-wirechat::actions.open-modal
                            component="wirechat.chat.group.links.send"
                            :conversation="$conversation->id"
                            :panel="$this->panel"
                            :arguments="['invite' => $primaryInvite->id]"
                            class="w-full"
                        >
                            <x-wirechat::button variant="outline" full-width>
                                <x-wirechat::glyph name="send" :mirror="true" />
                                {{ __('wirechat::chat.group.invite_link.actions.send_via_chat.label') }}
                            </x-wirechat::button>
                        </x-wirechat::actions.open-modal>
                    @endif
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-3 text-sm text-gray-500 dark:text-gray-400">
                    <span>
                        @if ($primaryInvite->usages === 0)
                            {{ __('wirechat::chat.group.invite_link.labels.primary_link_usage_empty') }}
                        @elseif ($primaryInvite->limit)
                            {{ __('wirechat::chat.group.invite_link.labels.primary_link_usage_limited', ['usages' => $primaryInvite->usages, 'limit' => $primaryInvite->limit]) }}
                        @else
                            {{ __('wirechat::chat.group.invite_link.labels.primary_link_usage_total', ['usages' => $primaryInvite->usages]) }}
                        @endif
                    </span>

                    @if ($canResetLink)
                        <x-wirechat::button variant="link" wire:click="resetLink" wire:loading.attr="disabled" wire:target="resetLink">
                            <x-wirechat::glyph name="reset" />
                            {{ __('wirechat::chat.group.invite_link.actions.reset_link.label') }}
                        </x-wirechat::button>
                    @endif
                </div>
            </div>
            </x-wirechat::section>
        @endif
        {{------------------}}
        {{-- Group Access --}}
        {{------------------}}
        <x-wirechat::section
            :title="__('wirechat::chat.group.invite_link.labels.group_access')"
            class=" dark:border-zinc-700 p-5"
        >

            @if ($canManageJoinRequests)
                <div class="rounded-xl bg-[var(--wc-light-secondary)] px-4 py-3 dark:bg-[var(--wc-dark-secondary)]">
                    <x-wirechat::actions.open-chat-drawer
                        component="wirechat.chat.group.join.requests"
                        :conversation="$conversation->id"
                        :panel="$this->panel"
                    >
                        <button type="button" class="flex w-full items-center justify-between gap-3 text-left">
                            <x-wirechat::glyph name="users" class="me-0!" />
                            <div>
                                <p class="font-medium">{{ __('wirechat::chat.group.invite_link.labels.join_requests') }}</p>
                                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('wirechat::chat.group.invite_link.labels.join_requests_helper') }}</p>
                            </div>

                            <span class="wc-gradient inline-flex min-w-10 items-center justify-center rounded-full bg-[var(--primary-600)] px-3 py-1 text-sm font-semibold text-white">
                                {{ $pendingJoinRequestsCount }}
                            </span>
                        </button>
                    </x-wirechat::actions.open-chat-drawer>
                </div>
            @endif

            <div class="flex flex-wrap gap-x-2 text-sm text-start items-center">
             <p class="text-sm leading-6 text-gray-600 dark:text-gray-300">
                @if ($requiresAdminApproval)
                    {{ __('wirechat::chat.group.invite_link.labels.group_access_requires_approval') }}
                @else
                    {{ __('wirechat::chat.group.invite_link.labels.group_access_open') }}
                @endif
            </p>

            @if ($canEditGroupAccess)
                <x-wirechat::actions.open-chat-drawer
                    component="wirechat.chat.group.permissions"
                    :conversation="$conversation->id"
                    :panel="$this->panel"
                >
                    <x-wirechat::button variant="link" class="whitespace-nowrap">
                        <x-wirechat::glyph name="edit" />
                        {{ __('wirechat::chat.group.invite_link.actions.edit_permissions.label') }}
                    </x-wirechat::button>
                </x-wirechat::actions.open-chat-drawer>
            @endif
            </div>

        </x-wirechat::section>

        {{------------------}}
        {{-- Group links --}}
        {{------------------}}
        @if ($canManageInvites && $primaryInviteUrl)
            <livewire:wirechat.chat.group.links.list
                :conversation="$conversation"
                :panel="$this->panel"
                :key="'group-additional-links-'.$conversation->getKey().'-'.$this->panel"
            />
        @endif
    </section>
    <x-wirechat::live :config="$this->liveUpdatesConfig()" />
</div>
