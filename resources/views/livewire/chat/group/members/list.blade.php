
<div x-data="wirechatMembers"
    x-bind:style="openMemberMenu === null ? {} : { overflow: 'hidden' }"
    @input="closeMemberMenu()"
    @click.outside="closeMemberMenu()"
    class="h-[calc(100vh_-_6rem)]  sm:h-[450px] bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] dark:text-white border border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-secondary)]  overflow-y-auto overflow-x-hidden  ">

    @include('wirechat::livewire.scripts')
    <header class=" sticky top-0 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] z-10 p-2">
        <div class="flex items-center justify-center pb-2">

            <x-wirechat::actions.close-modal>
            <button type="button" aria-label="{{ __('wirechat::chat.accessibility.back') }}" dusk="close_modal_button"
                class="p-2 ml-0 text-gray-600 hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] dark:hover:text-white rounded-full hover:text-gray-800 ">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                    stroke="currentColor" class=" w-5 w-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>

            </button>
            </x-wirechat::actions.close-modal>

            <h3 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class=" mx-auto font-semibold ">{{__('wirechat::chat.group.members.heading.label')}} </h3><span class="size-9 shrink-0" aria-hidden="true"></span>



        </div>

        {{-- Member limit error --}}
        <section class="flex flex-wrap items-center px-0 border-b border-zinc-200 dark:border-[var(--wc-dark-secondary)]">
            <x-wirechat::search-input :label="__('wirechat::chat.group.members.inputs.search.placeholder')" id="users-search-field"
                class="p-1 w-auto dark:bg-[var(--wc-dark-primary)] bg-[var(--wc-light-primary)]" />
        </section>

        @if ($canManageMembers)
            <section class="flex flex-wrap gap-2 pt-3 whitespace-nowrap [&>*]:grow">
                <x-wirechat::actions.open-modal component="wirechat.chat.group.members.past"
                    conversation="{{ $conversation?->id }}"  :panel="$this->panel">
                    <x-wirechat::button variant="filled"  type="button" class="w-full" >
                        <x-wirechat::glyph name="clock" />
                        {{ __('wirechat::chat.group.members.actions.past_members.label') }}
                    </x-wirechat::button>
                </x-wirechat::actions.open-modal>

                <x-wirechat::actions.open-modal component="wirechat.chat.group.members.banned"
                    conversation="{{ $conversation?->id }}"  :panel="$this->panel">
                    <x-wirechat::button variant="filled" type="button" class="w-full" >
                        <x-wirechat::glyph name="ban" />
                        {{ __('wirechat::chat.group.members.actions.banned_members.label') }}
                    </x-wirechat::button>
                </x-wirechat::actions.open-modal>
            </section>
        @endif

    </header>
    <div class="relative w-full p-2 ">
        {{-- <h5 class="text font-semibold text-gray-800 dark:text-gray-100">Recent Chats</h5> --}}
        <section class="my-4 grid">
            @if (count($participants)!=0)

                <ul x-ref="members" class="flex flex-col">

                    @foreach ($memberRows as [
                        'key' => $key,
                        'participant' => $participant,
                        'memberName' => $memberName,
                        'loopParticipantIsAuth' => $loopParticipantIsAuth,
                        'canMessageParticipant' => $canMessageParticipant,
                        'participantActionId' => $participantActionId,
                        'canManageMember' => $canManageMember,
                        'canToggleMemberAdmin' => $canToggleMemberAdmin,
                        'canRemoveOrBanMember' => $canRemoveOrBanMember,
                        'hasMemberActions' => $hasMemberActions,
                        'hasSingleMemberAction' => $hasSingleMemberAction,
                    ])
                        <li x-data="wirechatMemberRow(@js($participantActionId))" x-ref="button" wire:key="member-{{ $participantActionId }}"
                            @if ($hasMemberActions && ! $hasSingleMemberAction)
                                @click="toggleMemberMenu(memberMenuId)"
                            @else
                                tabindex="-1"
                            @endif
                            x-on:keydown.escape="escapeMenu($event, memberMenuId, $refs.toggle)"
                            :class="openMemberMenu !== memberMenuId || 'bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-secondary)]'"
                            @class([
                                'relative flex group gap-2 items-center p-2 py-3',
                                'cursor-pointer' => $hasMemberActions && ! $hasSingleMemberAction,
                            ])>

                            @if ($hasMemberActions && ! $hasSingleMemberAction)
                                <button type="button" x-ref="toggle"
                                    aria-label="{{ __('wirechat::chat.accessibility.member_actions', ['member' => $memberName]) }}"
                                    aria-expanded="false" x-bind:aria-expanded="(openMemberMenu === memberMenuId).toString()"
                                    class="absolute inset-0 cursor-pointer rounded-md outline-hidden focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500"></button>
                            @endif

                            <div class="flex cursor-pointer gap-2 items-center w-full min-w-0">
                                <x-wirechat::avatar src="{{ $participant->participantable?->wirechat_avatar_url }}"
                                    class="w-10 h-10 shrink-0" />

                                <div class="grid min-w-0 flex-1 grid-cols-[minmax(0,1fr)_auto] gap-x-2">
                                    <h6 @class(['transition-all truncate group-hover:underline col-start-1 min-w-0' ])>
                                        {{ $loopParticipantIsAuth ? __('wirechat::chat.labels.you') : $memberName }}</h6>
                                        @if ($participant->isOwner()|| $participant->isAdmin())
                                        <span  style="background-color: var(--wirechat-primary-color);" class=" col-start-2 row-start-1 row-span-2 self-center whitespace-nowrap shrink-0 dark:text-white text-xs font-medium ml-auto px-2.5 py-px rounded-sm ">
                                            {{$participant->isOwner()? __('wirechat::chat.group.members.labels.owner'): __('wirechat::chat.group.members.labels.admin')}}
                                        </span>
                                        @endif
                                        @if (filled($participant->participantable?->wirechat_subtitle))
                                            <p class="col-start-1 min-w-0 truncate text-sm text-gray-600 dark:text-gray-400">
                                                {{ $participant->participantable?->wirechat_subtitle }}</p>
                                        @endif
                                        <x-wirechat::person-status :status="$memberStatuses[$participant->getKey()] ?? null" class="col-start-1" />

                                </div>

                                @if ($hasMemberActions)
                                    <div @if ($hasSingleMemberAction) class="wc-single-action ms-auto shrink-0" @else x-cloak x-show="openMemberMenu === memberMenuId" @click.stop
                                        x-anchor.bottom-end="$refs.button"
                                        class="z-20 ml-auto shrink-0 bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-secondary)] border border-zinc-200 dark:border-zinc-700 py-4 shadow-lg rounded-md grid space-y-2 w-max min-w-52 max-w-[calc(100vw-2rem)]" @endif>
                                        {{-- <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6 text-gray-600 dark:text-gray-300  w-6 h-6">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                        </svg>   --}}

                                    @if ($canMessageParticipant)
                                        <x-wirechat::dropdown-button wire:click="sendMessage('{{ $participantActionId }}')" wire:loading.attr="disabled" wire:target="sendMessage"
                                            class="truncate ">
                                            <x-wirechat::glyph name="chat" />
                                            @if ($loopParticipantIsAuth)

                                            {{__('wirechat::chat.group.members.actions.send_message_to_yourself.label')}}
                                            @else

                                            {{__('wirechat::chat.group.members.actions.send_message_to_member.label',['member'=>$memberName ])}}
                                            @endif
                                        </x-wirechat::dropdown-button>
                                    @endif

                                    @if ($canManageMember)
                                        {{-- Only show admin actions to owner of group and if is not the current loop --}}
                                        {{--AND We only want to show admin actions if participant is not owner --}}
                                        @if ($canToggleMemberAdmin)
                                            @if ($participant->isAdmin())
                                                <x-wirechat::dropdown-button
                                                    wire:click="dismissAdmin('{{ $participantActionId }}')" wire:loading.attr="disabled" wire:target="dismissAdmin"
                                                    wire:confirm="{{__('wirechat::chat.group.members.actions.dismiss_admin.confirmation_message',['member'=>$memberName])}}"
                                                    class="  ">
                                                    <x-wirechat::glyph name="shield-off" />
                                                    {{__('wirechat::chat.group.members.actions.dismiss_admin.label')}}
                                                </x-wirechat::dropdown-button>
                                            @else
                                                <x-wirechat::dropdown-button
                                                    wire:click="makeAdmin('{{ $participantActionId }}')" wire:loading.attr="disabled" wire:target="makeAdmin"
                                                    wire:confirm="{{__('wirechat::chat.group.members.actions.make_admin.confirmation_message',['member'=>$memberName])}}"
                                                    class=" ">
                                                    <x-wirechat::glyph name="shield" />
                                                    {{__('wirechat::chat.group.members.actions.make_admin.label')}}
                                                </x-wirechat::dropdown-button>
                                            @endif
                                        @endif

                                            {{--AND We only want to show remove actions if participant is not owner of conversation because we don't want to remove owner--}}
                                            @if ($canRemoveOrBanMember)
                                            <x-wirechat::dropdown-button
                                                wire:click="removeFromGroup('{{ $participantActionId }}')" wire:loading.attr="disabled" wire:target="removeFromGroup"
                                                wire:confirm="{{__('wirechat::chat.group.members.actions.remove_from_group.confirmation_message',['member'=>$memberName])}}"
                                                class="text-red-700 dark:text-red-400 ">
                                                <x-wirechat::glyph name="user-minus" />
                                                {{__('wirechat::chat.group.members.actions.remove_from_group.label')}}
                                            </x-wirechat::dropdown-button>

                                            <x-wirechat::dropdown-button
                                                wire:click="banMember('{{ $participantActionId }}')" wire:loading.attr="disabled" wire:target="banMember"
                                                wire:confirm="{{__('wirechat::chat.group.members.actions.ban_member.confirmation_message',['member'=>$memberName])}}"
                                                class="text-red-700 dark:text-red-400 ">
                                                <x-wirechat::glyph name="ban" />
                                                {{__('wirechat::chat.group.members.actions.ban_member.label')}}
                                            </x-wirechat::dropdown-button>
                                            @endif

                                    @endif



                                    </div>
                                @endif
                            </div>

                        </li>
                    @endforeach



                </ul>

            @elseif (! $canLoadMore)

            <span class="m-auto">{{__('wirechat::chat.group.members.labels.no_members_found')}}</span>
            @endif

            {{-- Load more button --}}
            @if ($canLoadMore)
                <section class="w-full justify-center flex my-3">
                    <button dusk="loadMoreButton" x-ref="loadMembers" type="button" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore"
                        class=" text-sm dark:text-white hover:text-gray-700 transition-colors dark:hover:text-gray-400 dark:gray-200">
                        <x-wirechat::glyph name="down" />
                        {{__('wirechat::chat.group.members.actions.load_more.label')}}
                    </button>
                </section>
            @endif

        </section>
    </div>

    <x-wirechat::live :config="$this->liveUpdatesConfig()" />
</div>
