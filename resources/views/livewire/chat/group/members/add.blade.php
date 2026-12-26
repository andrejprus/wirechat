<div class="h-[calc(100vh_-_10rem)] rounded-2xl  sm:h-[450px] bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] dark:text-white border border-zinc-200 dark:border-zinc-700 overflow-y-auto overflow-x-hidden  ">

<header class=" sticky top-0 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] z-10 p-2">
    <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 pb-2 [&>:first-child]:justify-self-start [&>:last-child]:justify-self-end">

        <x-wirechat::actions.close-modal>
        <button type="button" aria-label="{{ __('wirechat::chat.accessibility.back') }}"
            class="p-2 ml-0 text-gray-600  hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] dark:hover:text-white rounded-full hover:text-gray-800">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                stroke="currentColor" class=" w-5 h-5">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
        </button>
        </x-wirechat::actions.close-modal>

        <h3 data-wc-dialog-title id="wc-title-{{ $this->getId() }}"  class="text-sm text-center font-semibold "  ><span>{{__('wirechat::chat.group.add_members.heading.label')}} </span> <span class="whitespace-nowrap">{{$newTotalCount}} / {{$maxGroupMembers}}</span></h3>

        <button
            wire:click="save"
            wire:loading.attr="disabled"
            wire:target='save'
            @disabled(count($selectedMembers)==0)
            @class([
                'p-2 disabled:cursor-not-allowed cursor-pointer disabled:hover:bg-inherit ml-0 text-gray-600 dark:text-gray-300  hover:bg-[var(--wc-light-secondary)] hover:dark:bg-[var(--wc-dark-secondary)] dark:hover:text-white rounded-full hover:text-gray-800',
                'cursor-not-allowed hover:bg-none dark:hover:bg-inherit hover:bg-inherit  opacity-70'=>count($selectedMembers)==0
            ])
            class="">
            {{__('wirechat::chat.group.add_members.actions.save.label')}}
        </button>

    </div>

    {{-- Member limit error --}}
    <div
      x-data="{ showError:false }"
      x-on:show-member-limit-error.window="
      showError=true;
      setTimeout(()=>{ showError=false; },1500);
      "
       class="text-red-600 dark:text-red-400 text-sm mx-auto ">
       <span x-transition x-show="showError">
        {{__('wirechat::chat.group.add_members.messages.members_limit_error',['count'=>$maxGroupMembers])}}
       </span>
    </div>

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

    <section class="  overflow-x-hidden my-1">
        <ul style="-ms-overflow-style: none;scrollbar-width: none;
          "
         class="flex w-full overflow-x-auto gap-3">

            @if ($selectedMembers)

                @foreach ($selectedMembers as $key => $member)
                    <x-wirechat::member-chip :member="$member" wire:key="selected-member-{{ md5($member->getMorphClass()) }}-{{ $member->getKey() }}" />
                @endforeach
            @endif




        </ul>
    </section>

</header>

<div class="relative w-full p-2 ">
    {{-- <h5 class="text font-semibold text-gray-800 dark:text-gray-100">Recent Chats</h5> --}}
    <section class="my-4">
        @if ($users)

            <ul class="overflow-auto flex flex-col">

                @foreach ($userRows as [
                    'key' => $key,
                    'user' => $user,
                    'isAlreadyAParticipant' => $isAlreadyAParticipant,
                    'isBanned' => $isBanned,
                    'needsContact' => $needsContact,
                ])
                    <li
                        wire:key="users-{{ md5((string) $user['type']) }}-{{ $user['id'] }}"
                        @class([
                            'flex group gap-2 items-center p-2',
                            'cursor-not-allowed opacity-60' => $isBanned || $needsContact,
                            'cursor-pointer' => ! $isBanned && ! $needsContact,
                        ])>

                        <button type="button"
                        {{-- The wire:click attribute is only rendered if $isAlreadyAParticipant is false. --}}
                         @if (!$isAlreadyAParticipant && ! $needsContact)
                         wire:click="toggleMember(@js((string) $user['id']), @js($user['type']))"
                         aria-pressed="{{ $selectedMembers->contains(fn($member) => (string) $member->getKey() === (string) $user['id'] && $member->getMorphClass() === $user['type']) ? 'true' : 'false' }}"
                         @else
                         aria-disabled="true"
                         @endif

                            @class([
                                'flex gap-2 items-center w-full min-w-0 text-start rounded-lg outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500',
                                'cursor-not-allowed' => $isBanned || $needsContact,
                                'cursor-pointer' => ! $isBanned && ! $needsContact,
                            ])>
                            <x-wirechat::avatar src="{{$user['wirechat_avatar_url']}}" class="w-10 h-10 shrink-0" />

                           <div @class(['min-w-0 flex-1', 'opacity-70' => $isAlreadyAParticipant || $isBanned]) >
                            <p
                            @class(['transition-all truncate', 'group-hover:underline ' => !$isAlreadyAParticipant && ! $needsContact])>
                                {{ $user['wirechat_name'] }}</p>

                            @if (filled($user['wirechat_subtitle'] ?? null))
                                <p class="truncate text-sm text-gray-500 dark:text-gray-400">
                                    {{ $user['wirechat_subtitle'] }}</p>
                            @endif

                             <span
                             @class(['text-gray-600 dark:text-gray-400 text-sm'])>
                                @if ($isAlreadyAParticipant)
                                {{__('wirechat::chat.group.add_members.messages.member_already_exists')}}
                                @elseif ($isBanned)
                                {{ __('wirechat::chat.group.add_members.messages.member_blocked') }}
                                @elseif ($needsContact)
                                {{ __('wirechat::chat.group.add_members.messages.contacts_only_label') }}
                                @endif
                            </span>
                           </div>

                            <div class="ml-auto shrink-0">
                                <x-wirechat::selection-mark :selected="$selectedMembers->contains(fn($member) => (string) $member->getKey() === (string) $user['id'] && $member->getMorphClass() === $user['type']) || $isAlreadyAParticipant" />
                            </div>
                        </button>

                    </li>
                @endforeach



            </ul>
        @endif
    </section>
</div>

</div>
