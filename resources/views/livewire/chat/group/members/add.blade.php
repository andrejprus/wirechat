<div class="h-[calc(100vh_-_10rem)] rounded-2xl  sm:h-[450px] max-h-[calc(100dvh-4rem)] bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] dark:text-white border border-zinc-200 dark:border-zinc-700 overflow-y-auto overflow-x-hidden overscroll-contain  ">

<header class=" sticky top-0 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] z-10 p-2">
    <x-wirechat::header-grid>

        <x-wirechat::actions.close-modal>
        <x-wirechat::back-button />
        </x-wirechat::actions.close-modal>

        <h3 data-wc-dialog-title id="wc-title-{{ $this->getId() }}"  class="text-sm text-center font-semibold "  ><span>{{__('wirechat::chat.group.add_members.heading.label')}} </span> <span class="whitespace-nowrap">{{$newTotalCount}} / {{$maxGroupMembers}}</span></h3>

        <x-wirechat::header-action wire:click="save" wire:loading.attr="disabled" wire:target="save" :inactive="count($selectedMembers) == 0" icon="user-plus">
            {{ __('wirechat::chat.group.add_members.actions.save.label') }}
        </x-wirechat::header-action>

    </x-wirechat::header-grid>

    <x-wirechat::member-limit-error>
        @lang('wirechat::chat.group.add_members.messages.members_limit_error', ['count' => $maxGroupMembers])
    </x-wirechat::member-limit-error>

    <section class="flex flex-wrap items-center px-0 border-b border-zinc-200 dark:border-zinc-700">
        <x-wirechat::search-input :label="__('wirechat::chat.group.add_members.inputs.search.placeholder')" id="users-search-field"
            class="w-auto p-1 dark:bg-none dark:bg-transparent bg-none" />
    </section>

    @if ($primaryInviteUrl)
        <section class="w-full flex  border-zinc-200 px-0 py-3 dark:border-zinc-700">
            <x-wirechat::actions.copy
                :value="$primaryInviteUrl"
                :success-message="__('wirechat::chat.group.invite_link.messages.copied_success')"
                :prompt-message="__('wirechat::chat.group.invite_link.messages.copy_prompt')"
                class="w-full"
            >
                <x-wirechat::button type="button" variant="filled" full-width class="gap-2">
                    <x-wirechat::icons.link class="size-5" />

                    <span>{{ __('wirechat::chat.group.add_members.actions.invite_via_link.label') }}</span>
                </x-wirechat::button>
            </x-wirechat::actions.copy>
        </section>
    @endif

    @if ($this->panel()->hasMessageRequests())
        <p class="py-2 text-xs text-zinc-500 dark:text-zinc-400" dusk="contacts_only_hint">
            {{ __('wirechat::chat.group.add_members.messages.'.($this->panel()->hasGroupInvitations() ? 'contacts_only_hint_invite' : 'contacts_only_hint')) }}
        </p>
    @endif

    @if ($countryNames !== '')
        <p class="py-2 text-xs text-zinc-500 dark:text-zinc-400" dusk="countries_hint">
            {{ __('wirechat::countries.only', ['countries' => $countryNames]) }}
        </p>
    @endif

    <section class="  overflow-x-hidden my-1">
        <x-wirechat::member-chips :members="$selectedMembers->all()" />
    </section>

</header>

<div class="relative w-full p-2 ">
    <div wire:loading.delay wire:target="search" class="w-full"><x-wirechat::skeleton shape="rows" :count="4" /></div>
    <section wire:loading.delay.remove wire:target="search" class="my-4">
        @if ($ownAccountSearched)
            <x-wirechat::empty-state icon="user" dusk="own_account_search">{{ __('wirechat::search.own_account') }}</x-wirechat::empty-state>
        @elseif (filled($search) && collect($users)->isEmpty())
            <x-wirechat::empty-state icon="users" dusk="people_search_empty" :title="__('wirechat::lists.none_found')" :hint="__('wirechat::search.people_hint')" />
        @elseif ($users)

            <ul class="overflow-auto flex flex-col">

                @foreach ($userRows as [
                    'key' => $key,
                    'user' => $user,
                    'isAlreadyAParticipant' => $isAlreadyAParticipant,
                    'isSelected' => $isSelected,
                    'isBanned' => $isBanned,
                    'needsContact' => $needsContact,
                    'outsideLimits' => $outsideLimits,
                    'limitLabel' => $limitLabel,
                ])
                    <li
                        wire:key="users-{{ md5((string) $user['type']) }}-{{ $user['id'] }}"
                        @class([
                            'flex group gap-2 items-center p-2',
                            'cursor-not-allowed opacity-60' => $isBanned || $needsContact || $outsideLimits,
                            'cursor-pointer' => ! $isBanned && ! $needsContact && ! $outsideLimits,
                        ])>

                        <x-wirechat::button variant="plain"
                            :wire:click="! $isAlreadyAParticipant && ! $isBanned && ! $needsContact && ! $outsideLimits ? 'toggleMember('.json_encode((string) $user['id']).', '.json_encode($user['type']).')' : null"
                            :aria-pressed="! $isAlreadyAParticipant && ! $isBanned && ! $needsContact && ! $outsideLimits ? ($isSelected ? 'true' : 'false') : null"
                            :disabled="$isAlreadyAParticipant || $isBanned || $needsContact || $outsideLimits"
                            :aria-disabled="$isAlreadyAParticipant || $isBanned || $needsContact || $outsideLimits ? 'true' : null"
                            @class([
                                'flex gap-2 items-center w-full min-w-0 text-start rounded-lg outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500',
                                'cursor-not-allowed' => $isBanned || $needsContact || $outsideLimits,
                                'cursor-pointer' => ! $isBanned && ! $needsContact && ! $outsideLimits,
                            ])>
                            <x-wirechat::avatar :src="$user['wirechat_avatar_url']" class="w-10 h-10 shrink-0" />

                           <div @class(['min-w-0 flex-1', 'opacity-70' => $isAlreadyAParticipant || $isBanned]) >
                            <p
                            @class(['transition-all truncate', 'group-hover:underline ' => !$isAlreadyAParticipant && ! $needsContact && ! $outsideLimits])>
                                {{ $user['wirechat_name'] }}</p>

                            <x-wirechat::person-about :subtitle="$user['wirechat_subtitle'] ?? null" :status="$user['presence'] ?? null" :text-status="$user['text_status'] ?? null" />

                             <span
                             @class(['text-gray-600 dark:text-gray-400 text-sm'])>
                                @if ($isAlreadyAParticipant)
                                {{__('wirechat::chat.group.add_members.messages.member_already_exists')}}
                                @elseif ($isBanned)
                                {{ __('wirechat::chat.group.add_members.messages.member_blocked') }}
                                @elseif ($outsideLimits)
                                {{ $limitLabel }}
                                @elseif ($needsContact)
                                {{ __('wirechat::chat.group.add_members.messages.contacts_only_label') }}
                                @endif
                            </span>
                           </div>

                            <div class="ml-auto shrink-0">
                                <x-wirechat::selection-mark :selected="$isSelected || $isAlreadyAParticipant" />
                            </div>
                        </x-wirechat::button>

                    </li>
                @endforeach



            </ul>
        @endif
    </section>
</div>

</div>
