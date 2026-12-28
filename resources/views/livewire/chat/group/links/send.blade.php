<div class="h-[calc(100vh_-_10rem)] sm:h-[450px] max-h-[calc(100dvh-4rem)] bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] dark:text-white border border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-secondary)] overflow-y-auto overflow-x-hidden overscroll-contain rounded-2xl">
    <header class="sticky top-0 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] z-10 p-2">
        <x-wirechat::header-grid>
            <x-wirechat::actions.close-modal>
                <x-wirechat::back-button />
            </x-wirechat::actions.close-modal>

            <h3 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="text-sm text-center font-semibold">{{ __('wirechat::chat.group.invite_link.send_via_chat.heading.label') }}</h3>

            <x-wirechat::header-action wire:click="save" wire:loading.attr="disabled" wire:target="save" :inactive="count($selectedMembers) == 0" icon="send" :icon-mirror="true">
                {{ __('wirechat::chat.group.invite_link.send_via_chat.actions.send.label') }}
            </x-wirechat::header-action>
        </x-wirechat::header-grid>

        <section class="flex flex-wrap items-center px-0 border-b border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-secondary)]">
            <x-wirechat::search-input :label="__('wirechat::chat.group.invite_link.send_via_chat.inputs.search.placeholder')"
                class="p-2 w-auto dark:bg-none dark:bg-transparent bg-none" />
        </section>

        <section class="overflow-x-hidden my-2">
            <x-wirechat::member-chips :members="$selectedMembers->all()" key-prefix="selected-invite-member-" />
        </section>
    </header>

    <div class="relative w-full p-2">
        <div wire:loading.delay wire:target="search" class="w-full"><x-wirechat::skeleton shape="rows" :count="4" /></div>
        <section wire:loading.delay.remove wire:target="search" class="my-4">
            @if ($ownAccountSearched)
                <x-wirechat::empty-state icon="user" dusk="own_account_search">{{ __('wirechat::search.own_account') }}</x-wirechat::empty-state>
            @elseif (filled($search) && collect($users)->isEmpty())
                <x-wirechat::empty-state icon="users" dusk="people_search_empty" :title="__('wirechat::lists.none_found')" :hint="__('wirechat::search.people_hint')" />
            @elseif ($users)
                <ul class="overflow-auto flex flex-col">
                    @foreach ($userRows as ['user' => $user, 'isSelected' => $isSelected])
                        <li wire:key="invite-users-{{ md5((string) $user['type']) }}-{{ $user['id'] }}" class="flex cursor-pointer group gap-2 items-center p-2">
                            <x-wirechat::button variant="plain" wire:click="toggleMember({{ json_encode((string) $user['id']) }}, {{ json_encode($user['type']) }})"
                                aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                class="flex cursor-pointer gap-2 items-center w-full min-w-0 text-start rounded-lg outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
                                <x-wirechat::avatar :src="$user['wirechat_avatar_url']" class="w-10 h-10 shrink-0" />

                                <div class="min-w-0 flex-1">
                                    <p class="transition-all truncate group-hover:underline">{{ $user['wirechat_name'] }}</p>

                                    <x-wirechat::person-about :subtitle="$user['wirechat_subtitle'] ?? null" :text-status="$user['text_status'] ?? null" />
                                </div>

                                <div class="ml-auto shrink-0">
                                    @if ($isSelected)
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
