<header data-wc-topbar data-wc-chat-header="{{ $conversation->id }}"
    @if ($conversation->isSelfConversation())
        x-on:wc-profile-updated.window="$wire.$refresh()"
    @endif
    class="w-full sticky inset-x-0 top-0 z-10 flex flex-col bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-secondary)]">

    <div class="border-b border-zinc-200/80 dark:border-zinc-700/60 flex w-full items-center px-4 py-3 gap-2 md:gap-4">

        {{-- Return --}}
        @if ($this->isWidget() || $chatsRoute === null)
            <x-wirechat::button
                variant="plain"
                aria-label="{{ __('wirechat::chat.actions.close_chat.label') }}"
                @click="$dispatch('close-chat', { conversation: {{ json_encode($conversation->id) }} })"
                dusk="return_to_home_button_dispatch"
                class="shrink-0 cursor-pointer rounded-full p-1 transition-colors hover:bg-zinc-100 dark:text-white dark:hover:bg-zinc-800 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500"
                id="{{ $this->wirechatElementId('chatReturn') }}">
                <x-wirechat::icons.chevron-left class="rtl:rotate-180" />
            </x-wirechat::button>
        @else
            <x-wirechat::link wire:navigate=""
                href="{{ $chatsRoute }}"
                aria-label="{{ __('wirechat::chat.actions.close_chat.label') }}"
                dusk="return_to_home_button_link"
                class="shrink-0 cursor-pointer rounded-full p-1 transition-colors hover:bg-zinc-100 dark:text-white dark:hover:bg-zinc-800 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 lg:hidden"
                id="{{ $this->wirechatElementId('chatReturn') }}">
                <x-wirechat::icons.chevron-left class="rtl:rotate-180" />
            </x-wirechat::link>
        @endif

        {{-- Receiver wirechat::Avatar --}}
        <section class="flex w-full min-w-0 items-center gap-1">
            <div class="min-w-0 flex-1 relative">

                {{-- Group --}}
                @if ($conversation->isGroup())
                    <x-wirechat::actions.show-group-info 
                        conversation="{{ $conversation->id }}"
                        widget="{{ $this->isWidget() }}"
                         panel="{{$this->panel}}"
                        >
                        <x-wirechat::button variant="plain" data-wc-header-info class="flex w-full items-center gap-2 cursor-pointer rounded-lg outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
                            <x-wirechat::avatar disappearing="{{ $conversation->hasDisappearingTurnedOn() }}"
                                :group="true" :src="$group?->coverImageUrl('small', $this->panel()) "
                                class="h-8 w-8 lg:w-10 lg:h-10 " />
                            <span class="flex min-h-13 -my-2 min-w-0 flex-1 flex-col justify-center text-start">
                                <span class="line-clamp-2 w-full wrap-anywhere text-[15px] leading-4.5 font-semibold text-zinc-900 dark:text-white">
                                    {{ $group?->name }}
                                    @if ($group?->meta['verified'] ?? false)
                                        <x-wirechat::glyph name="shield" bare class="inline size-4 text-primary-600 dark:text-primary-400" />
                                        <span class="sr-only">{{ __('wirechat::chat.group.verified') }}</span>
                                    @endif
                                </span>
                                @include('wirechat::livewire.chat.partials.status')
                            </span>
                        </x-wirechat::button>
                    </x-wirechat::actions.show-group-info>
                @else
                    {{-- Not Group --}}
                    @if ($hasActiveMessageRequest)
                        <div class="flex items-center gap-2">
                            <x-wirechat::avatar disappearing="{{ $conversation->hasDisappearingTurnedOn() }}"
                                :group="false" :src="$receiver?->wirechat_avatar_url ?? null"
                                class="h-8 w-8 lg:w-10 lg:h-10 " />
                            <span class="line-clamp-2 min-w-0 flex-1 wrap-anywhere text-[15px] leading-4.5 font-semibold text-zinc-900 dark:text-white">
                                @include('wirechat::livewire.chat.partials.receiver-name')
                            </span>
                        </div>
                    @else
                        <x-wirechat::actions.show-chat-info
                        conversation="{{ $conversation->id }}"
                            widget="{{ $this->isWidget() }}"
                            panel="{{$this->panel}}">
                            <x-wirechat::button variant="plain" data-wc-header-info class="flex w-full items-center gap-2 cursor-pointer rounded-lg outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
                                <span class="relative shrink-0">
                                    <x-wirechat::avatar disappearing="{{ $conversation->hasDisappearingTurnedOn() }}"
                                        :group="false" :src="$receiver?->wirechat_avatar_url ?? null"
                                        class="h-8 w-8 lg:w-10 lg:h-10 " />
                                    @if ($this->panel()->hasPresence() && ! $conversation->isSelfConversation())
                                        <span class="wc-online-dot" data-wc-online="{{ $conversation->getKey() }}" wire:ignore hidden></span>
                                    @endif
                                </span>
                                <span class="flex min-h-13 -my-2 min-w-0 flex-1 flex-col justify-center text-start">
                                    <span class="line-clamp-2 w-full wrap-anywhere text-[15px] leading-4.5 font-semibold text-zinc-900 dark:text-white">
                                        @include('wirechat::livewire.chat.partials.receiver-name')
                                    </span>
                                    @include('wirechat::livewire.chat.partials.status')
                                    <x-wirechat::user-status :status="$peerStatus ?? null" class="text-xs leading-4" />
                                </span>
                            </x-wirechat::button>
                        </x-wirechat::actions.show-chat-info>
                    @endif
                @endif


            </div>

            {{-- Header Actions --}}
            <div class="ms-auto flex shrink-0 items-center gap-1">
                @if ($this->panel()->hasMessageSearch())
                    <x-wirechat::header-button dusk="chat-search-button" data-wc-header-search x-on:click="$dispatch('wc-search-open')"
                        aria-label="{{ __('wirechat::chat.search.title') }}" title="{{ __('wirechat::chat.search.title') }}">
                        <x-wirechat::glyph name="search" bare class="size-5" stroke="1.9" />
                    </x-wirechat::header-button>
                @endif
                @if ($muted)
                    {{-- Says that the chat is muted, and undoes it. --}}
                    <x-wirechat::header-button dusk="chat-muted-button" wire:click="unmuteConversation"
                        aria-label="{{ __('wirechat::chat.mute.muted') }}. {{ __('wirechat::chat.mute.unmute') }}" title="{{ __('wirechat::chat.mute.muted') }}. {{ __('wirechat::chat.mute.unmute') }}">
                        <x-wirechat::icons.bell-slash />
                    </x-wirechat::header-button>
                @endif
                @if ($hasChatLock ?? false)
                    <x-wirechat::header-button dusk="chat-lock-now" wire:click="lockChatNow"
                        aria-label="{{ __('wirechat::chat_lock.lock_now') }}" title="{{ __('wirechat::chat_lock.lock_now') }}">
                        <x-wirechat::glyph name="lock" bare class="size-5" stroke="1.9" />
                    </x-wirechat::header-button>
                @endif
                @if (! $hasChatMenu)
                    <div class="wc-single-action">
                        @if ($this->isWidget() || $chatsRoute === null)
                            <x-wirechat::button variant="plain" dusk="chat-close-button" data-conversation-id="{{ $conversationActionId }}"
                                @click="$dispatch('close-chat', { conversation: $el.dataset.conversationId })"
                                aria-label="{{ __('wirechat::chat.actions.close_chat.label') }}" title="{{ __('wirechat::chat.actions.close_chat.label') }}" icon="x">
                                </x-wirechat::button>
                        @else
                            <x-wirechat::link href="{{ $chatsRoute }}" dusk="chat-close-button"
                                aria-label="{{ __('wirechat::chat.actions.close_chat.label') }}" title="{{ __('wirechat::chat.actions.close_chat.label') }}" icon="x">
                                </x-wirechat::link>
                        @endif
                    </div>
                @else
                <x-wirechat::dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <x-wirechat::header-button aria-label="{{ __('wirechat::chat.accessibility.chat_options') }}" aria-expanded="false" x-bind:aria-expanded="open.toString()">
                            {{-- The dots take the button's colour, not the icon's own. --}}
                            <x-wirechat::icons.ellipsis-vertical class="dark:text-inherit!" />

                        </x-wirechat::header-button>
                    </x-slot>
                    <x-slot name="content">


                        @if ($conversation->isGroup())
                            {{-- Open group info button --}}
                            <x-wirechat::actions.show-group-info conversation="{{ $conversation->id }}"
                                widget="{{ $this->isWidget() }}" panel="{{ $this->panel }}">
                                <x-wirechat::dropdown-item>
                                    <x-wirechat::glyph name="info" />
                                    {{ __('wirechat::chat.actions.open_group_info.label') }}
                                </x-wirechat::dropdown-item>
                            </x-wirechat::actions.show-group-info>
                        @elseif (! $hasActiveMessageRequest)
                            {{-- Open chat info button --}}
                            <x-wirechat::actions.show-chat-info conversation="{{ $conversation->id }}"
                                widget="{{ $this->isWidget() }}" panel="{{ $this->panel }}">
                                <x-wirechat::dropdown-item>
                                    <x-wirechat::glyph name="info" />
                                    {{ __('wirechat::chat.actions.open_chat_info.label') }}
                                </x-wirechat::dropdown-item>
                            </x-wirechat::actions.show-chat-info>
                        @endif

                        @include('wirechat::livewire.chat.partials.secret-start')

                        @if ($canMute && $muted)
                            <x-wirechat::dropdown-item dusk="unmute-chat-action" wire:click="unmuteConversation">
                                <x-wirechat::glyph name="bell" />
                                {{ __('wirechat::chat.mute.unmute') }}
                            </x-wirechat::dropdown-item>
                        @elseif ($canMute)
                            <p class="px-2 pt-2 text-xs font-semibold text-zinc-500 dark:text-zinc-400">{{ __('wirechat::chat.mute.mute') }}</p>
                            @if ($conversation->isGroup())
                                <p class="px-2 text-xs text-zinc-500 dark:text-zinc-400">{{ __('wirechat::chat.mute.mentions') }}</p>
                            @endif
                            @foreach ($muteDurations as $duration)
                                <x-wirechat::dropdown-item dusk="mute-chat-{{ $duration }}" wire:click="muteConversation('{{ $duration }}')">
                                    <x-wirechat::glyph name="bell-off" />
                                    {{ __('wirechat::chat.mute.'.$duration) }}
                                </x-wirechat::dropdown-item>
                            @endforeach
                        @endif


                        @if ($this->isWidget() || $chatsRoute === null)
                            <x-wirechat::dropdown-item
                                data-conversation-id="{{ $conversationActionId }}"
                                @click="$dispatch('close-chat', { conversation: $el.dataset.conversationId })">
                                <x-wirechat::glyph name="x" />
                                @lang('wirechat::chat.actions.close_chat.label')
                            </x-wirechat::dropdown-item>
                        @else
                            <x-wirechat::dropdown-link href="{{ $chatsRoute }}" class="shrink-0">
                                <x-wirechat::glyph name="x" />
                                @lang('wirechat::chat.actions.close_chat.label')
                            </x-wirechat::dropdown-link>
                        @endif


                        {{-- Only show delete and clear if conversation is NOT group --}}
                        @if (!$conversation->isGroup() && ! $hasActiveMessageRequest)
                            @if($this->panel()->hasClearChatAction())
                            <x-wirechat::dropdown-item dusk="clear-chat-action" wire:click="clearConversation" data-wc-danger wire:confirm="{{ __('wirechat::chat.actions.clear_chat.confirmation_message') }}">
                                <x-wirechat::glyph name="broom" />
                                @lang('wirechat::chat.actions.clear_chat.label')
                            </x-wirechat::dropdown-item>
                            @endif

                           @if($this->panel()->hasDeleteChatAction())
                            <x-wirechat::dropdown-item dusk="delete-chat-action" wire:click="deleteConversation" data-wc-danger wire:confirm="{{ __('wirechat::chat.actions.delete_chat.confirmation_message') }}" class="text-red-700 dark:text-red-400">
                                <x-wirechat::glyph name="trash" />
                                @lang('wirechat::chat.actions.delete_chat.label')
                            </x-wirechat::dropdown-item>
                           @endif

                        @endif


                        @if ($conversation->isGroup() && ! $ownsGroup)
                            <x-wirechat::dropdown-item wire:click="exitConversation" data-wc-danger wire:confirm="{{ __('wirechat::chat.actions.exit_group.confirmation_message') }}" class="text-red-700 dark:text-gray-400">
                                <x-wirechat::glyph name="logout" :mirror="true" />
                                @lang('wirechat::chat.actions.exit_group.label')
                            </x-wirechat::dropdown-item>
                        @endif

                    </x-slot>
                </x-wirechat::dropdown>
                @endif

                {{-- Nothing by default. A host can add this view. A narrow widget shows it above the chat list. --}}
                @includeIf('wirechat::livewire.partials.account', ['panel' => $this->panel, 'widget' => $this->isWidget(), 'spot' => 'chat', 'class' => $this->isWidget() ? 'hidden @3xl:block' : ''])

            </div>
        </section>


    </div>

    @if ($canReviewJoinRequests)
        <div
            x-data="wirechatJoinRequests({
                key: @js('wirechat.join-requests-banner.' . $this->panel()->getId() . '.' . $this->wirechatViewer . '.' . $conversation->getKey()),
                conversationId: @js($conversation->id),
                pendingCount: @js($pendingJoinRequestsCount),
                summary: @js(trans_choice('wirechat::chat.group.join.requests.labels.summary', $pendingJoinRequestsCount, ['count' => $pendingJoinRequestsCount])),
                latestRequestId: @js($latestJoinRequestId),
            })"
            x-cloak x-show="pendingCount > 0 && !joinRequestsBannerDismissed"
            x-on:wirechat-join-requests-banner-updated.window="handleBannerUpdate($event.detail)"
            class="border-zinc-100 bg-zinc-50 px-2 py-3 shadow-sm dark:border-zinc-700 dark:bg-zinc-800/60 lg:px-4">
            <div class="mx-auto flex w-full items-center justify-between gap-3 rounded-2xl px-1 text-sm">
                <x-wirechat::actions.open-chat-drawer
                    component="wirechat.chat.group.join.requests"
                    :conversation="$conversation->id"
                    :panel="$this->panel"
                    class="min-w-0 flex-1"
                >
                    <x-wirechat::button variant="plain" class="block w-full text-left">
                        <div class="flex items-center gap-2">
                            <x-wirechat::icons.user-clock class="ml-1 size-5 dark:text-zinc-300" />

                            <span class="font-bold text-[var(--primary-600)] dark:text-[var(--primary-400)]">
                                {{ __('wirechat::chat.group.join.requests.labels.review') }}
                            </span>

                            <span class="font-medium text-[var(--primary-600)] dark:text-[var(--primary-400)]" x-text="pendingCount">
                                {{ $pendingJoinRequestsCount }}
                            </span>

                            <span class="truncate font-medium text-gray-700 dark:text-white/80" x-text="summary">
                                {{ trans_choice('wirechat::chat.group.join.requests.labels.summary', $pendingJoinRequestsCount, ['count' => $pendingJoinRequestsCount]) }}
                            </span>
                        </div>
                    </x-wirechat::button>
                </x-wirechat::actions.open-chat-drawer>

                <x-wirechat::button variant="plain" @click.stop="dismissBanner()"
                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-full text-zinc-500 transition hover:bg-zinc-200/70 hover:text-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-700/70 dark:hover:text-white"
                    aria-label="{{ __('wirechat::chat.group.join.requests.actions.dismiss_banner.label') }}">
                    <x-wirechat::icons.x class="size-4" />
                </x-wirechat::button>
            </div>
        </div>
    @endif

    @if ($conversation->isGroup() && filled($group?->meta['announcement'] ?? null))
        <p class="flex items-start gap-2 border-b border-zinc-200/80 px-4 py-2 text-sm dark:border-zinc-700/60 dark:text-white">
            <x-wirechat::glyph name="megaphone" bare class="mt-0.5 size-4 shrink-0" />
            <span class="sr-only">{{ __('wirechat::chat.group.announcement') }}</span>
            <span class="min-w-0 wrap-anywhere" dir="auto">{{ $group->meta['announcement'] }}</span>
        </p>
    @endif
</header>
