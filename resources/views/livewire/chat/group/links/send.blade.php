<div class="h-[calc(100vh_-_10rem)] sm:h-[450px] bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] dark:text-white border border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-secondary)] overflow-y-auto overflow-x-hidden rounded-2xl">
    <header class="sticky top-0 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] z-10 p-2">
        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 pb-2 [&>:first-child]:justify-self-start [&>:last-child]:justify-self-end">
            <x-wirechat::actions.close-modal>
                <x-wirechat::button variant="plain" aria-label="{{ __('wirechat::chat.accessibility.back') }}" class="p-2 ml-0 text-gray-600 hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] dark:hover:text-white rounded-full hover:text-gray-800">
                    <x-wirechat::icons.grp-arrow-left class="w-5 h-5" />
                </x-wirechat::button>
            </x-wirechat::actions.close-modal>

            <h3 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="text-sm text-center font-semibold">{{ __('wirechat::chat.group.invite_link.send_via_chat.heading.label') }}</h3>

            <x-wirechat::button variant="plain" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                :disabled="count($selectedMembers) == 0"
                @class([
                    'p-2 disabled:cursor-not-allowed cursor-pointer disabled:hover:bg-inherit ml-0 text-gray-600 dark:text-gray-300 hover:bg-[var(--wc-light-secondary)] hover:dark:bg-[var(--wc-dark-secondary)] dark:hover:text-white rounded-full hover:text-gray-800',
                    'cursor-not-allowed hover:bg-none dark:hover:bg-inherit hover:bg-inherit opacity-70' => count($selectedMembers) == 0,
                ])>
                <x-wirechat::glyph name="send" :mirror="true" />
                {{ __('wirechat::chat.group.invite_link.send_via_chat.actions.send.label') }}
            </x-wirechat::button>
        </div>

        <section class="flex flex-wrap items-center px-0 border-b border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-secondary)]">
            <x-wirechat::search-input :label="__('wirechat::chat.group.invite_link.send_via_chat.inputs.search.placeholder')"
                class="p-2 w-auto dark:bg-none dark:bg-transparent bg-none" />
        </section>

        <section class="overflow-x-hidden my-2">
            <ul style="-ms-overflow-style: none; scrollbar-width: none;" class="flex w-full overflow-x-auto gap-3">
                @foreach ($selectedMembers as $member)
                    <x-wirechat::member-chip :member="$member" wire:key="selected-invite-member-{{ md5($member->getMorphClass()) }}-{{ $member->getKey() }}" />
                @endforeach
            </ul>
        </section>
    </header>

    <div class="relative w-full p-2">
        <section class="my-4">
            @if ($users)
                <ul class="overflow-auto flex flex-col">
                    @foreach ($users as $key => $user)
                        <li wire:key="invite-users-{{ md5((string) $user['type']) }}-{{ $user['id'] }}" class="flex cursor-pointer group gap-2 items-center p-2">
                            <x-wirechat::button variant="plain" wire:click="toggleMember({{ json_encode((string) $user['id']) }}, {{ json_encode($user['type']) }})"
                                aria-pressed="{{ $selectedMembers->contains(fn($member) => (string) $member->getKey() === (string) $user['id'] && $member->getMorphClass() === $user['type']) ? 'true' : 'false' }}"
                                class="flex cursor-pointer gap-2 items-center w-full min-w-0 text-start rounded-lg outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
                                <x-wirechat::avatar src="{{ $user['wirechat_avatar_url'] }}" class="w-10 h-10 shrink-0" />

                                <div class="min-w-0 flex-1">
                                    <p class="transition-all truncate group-hover:underline">{{ $user['wirechat_name'] }}</p>

                                    @if (filled($user['wirechat_subtitle'] ?? null))
                                        <p class="truncate text-sm text-gray-500 dark:text-gray-400">
                                            {{ $user['wirechat_subtitle'] }}</p>
                                    @endif
                                </div>

                                <div class="ml-auto shrink-0">
                                    @if ($selectedMembers->contains(fn($member) => (string) $member->getKey() === (string) $user['id'] && $member->getMorphClass() === $user['type']))
                                        <x-wirechat::icons.grp-check-square class="bi bi-check2-square w-6 h-6 text-green-500" />
                                    @else
                                        <x-wirechat::selection-mark />
                                    @endif
                                </div>
                            </x-wirechat::button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
