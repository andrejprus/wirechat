<div class=" max-w-xl rounded-2xl border border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] p-6 text-gray-900 shadow-xl dark:text-white">
    <x-wirechat::modal-header :title="__('wirechat::chat.group.join.lobby.heading.label')" :title-id="'wc-title-'.$this->getId()" :focus-title="true" />

    <div class="mt-6 space-y-6">
        <div class="flex items-start gap-4">
            <x-wirechat::avatar group :src="$group?->cover_url" class="size-16 shrink-0" />

            <div class="w-full flex flex-col gap-1">
                <h4 class="text-xl font-semibold wrap-break-word">{{ $group?->name ?: __('wirechat::chat.group.join.lobby.labels.default_group_name') }}</h4>
                @if (! $requiresPassword && filled($group?->description))
                <p class=" text-sm  text-gray-600 dark:text-gray-300">{{ $group->description }}</p>
                @endif
            </div>
        </div>
        @if (! $requiresPassword)
            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ trans_choice('wirechat::chat.group.join.lobby.labels.members_count', $conversation?->participants_count ?? 0, ['count' => $conversation?->participants_count ?? 0]) }}
            </p>
        @endif
        @if (! $requiresPassword && $membersPreview->isNotEmpty())
            <div class="flex items-center overflow-x-auto  -space-x-5 pb-1">
                @foreach ($membersPreview as $participant)
                    <div class="flex  flex-col" wire:key="preview-member-{{ $participant->id }}">
                        <x-wirechat::avatar :src="$participant->participantable?->wirechat_avatar_url" class="size-10" />
                    </div>
                @endforeach
                @if ($remainingMembersCount > 0)
                    <div
                        aria-label="{{ trans_choice('wirechat::chat.group.join.lobby.labels.more_members', $remainingMembersCount, ['count' => $remainingMembersCount]) }}"
                        class="flex ml-6 size-10 shrink-0 items-center justify-center rounded-full border border-[var(--wc-light-border)] bg-[var(--wc-light-secondary)] text-xs font-semibold text-gray-700 dark:border-[var(--wc-dark-border)] dark:bg-[var(--wc-dark-secondary)] dark:text-gray-200"
                    >
                        +{{ number_format($remainingMembersCount) }}
                    </div>
                @endif
            </div>
        @endif

        <div
            @class([
                'rounded-xl px-4 py-3 text-sm leading-6',
                'bg-[var(--wc-light-secondary)] text-gray-700 dark:bg-[var(--wc-dark-secondary)] dark:text-gray-200' => ! $joinBlocked && $limitNotice === null,
                'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300 border border-yellow-200 dark:border-yellow-800/50' => $joinBlocked || $limitNotice !== null,
            ])>
            @if ($isMember)
                {{ __('wirechat::chat.group.join.lobby.labels.already_member') }}
            @elseif ($joinBlocked)
                {{ __('wirechat::chat.group.join.lobby.labels.join_blocked') }}
            @elseif ($limitNotice !== null)
                {{ $limitNotice }}
            @elseif ($hasPendingJoinRequest)
                {{ __('wirechat::chat.group.join.lobby.labels.pending_review') }}
            @elseif ($requiresApproval)
                {{ __('wirechat::chat.group.join.lobby.labels.requires_approval') }}
            @elseif ($requiresPassword)
                {{ __('wirechat::group_password.join_hint') }}
            @else
                {{ __('wirechat::chat.group.join.lobby.labels.open_access') }}
            @endif
        </div>

        @if ($requiresPassword && ! $joinBlocked && $limitNotice === null && ! $hasPendingJoinRequest)
            <div class="flex flex-col gap-2">
                <x-wirechat::label for="{{ $this->getId() }}-password">{{ __('wirechat::group_password.enter') }}</x-wirechat::label>
                <x-wirechat::input id="{{ $this->getId() }}-password" type="password" wire:model="password" wire:keydown.enter.prevent="proceed" maxlength="72" autocomplete="new-password" dusk="join_password_field"
                    class="wc-input w-full rounded-lg border border-zinc-200 bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:text-white" />

                @error('password')
                    <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                @enderror
            </div>
        @endif

        @if ($rules !== [])
            <section aria-label="{{ __('wirechat::group_rules.title') }}" class="flex flex-col gap-2" dusk="join_rules">
                <h5 class="text-sm font-semibold">{{ __('wirechat::group_rules.read_before') }}</h5>
                <div tabindex="0" class="max-h-40 overflow-y-auto rounded-xl border border-zinc-200 px-4 py-3 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700">
                    <x-wirechat::group-rules :segments="$rules" />
                </div>
                @if ($rulesUrl)
                    <x-wirechat::link :href="$rulesUrl" target="_blank" rel="noopener" class="text-sm font-medium text-primary-600 dark:text-primary-400">{{ __('wirechat::group_rules.open_page') }}</x-wirechat::link>
                @endif
            </section>
        @endif

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
    
            <x-wirechat::button
            variant="subtle"
            x-on:click="Livewire.dispatch('closeWirechatModal')" icon="x"
            >
               {{ __('wirechat::chat.group.join.lobby.actions.cancel.label') }}
            </x-wirechat::button>
            @if (! $joinBlocked && $limitNotice === null)
                <x-wirechat::button
                    wire:click="proceed"
                    wire:loading.attr="disabled"
                    size="sm" icon="login" :icon-mirror="true"
                    >
                    @if ($isMember)
                        {{ __('wirechat::chat.group.join.lobby.actions.open_group.label') }}
                    @elseif ($hasPendingJoinRequest)
                        {{ __('wirechat::chat.group.join.lobby.actions.request_pending.label') }}
                    @elseif ($requiresApproval)
                        {{ __('wirechat::chat.group.join.lobby.actions.request_to_join.label') }}
                    @else
                        {{ __('wirechat::chat.group.join.lobby.actions.join_group.label') }}
                    @endif
                </x-wirechat::button>
            @endif

         
        </div>
    </div>
    <x-wirechat::live :config="$this->liveUpdatesConfig()" />
</div>
