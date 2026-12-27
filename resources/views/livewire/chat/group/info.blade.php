<div id="{{ $this->wirechatElementId('group-info-modal') }}" class="bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)]     min-h-screen">
    <x-wirechat::live :config="$this->liveUpdatesConfig()" />



    <section class="flex gap-3 z-10 items-center px-7 py-3 sticky top-0 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)]">
        <button type="button" aria-label="{{ __('wirechat::chat.accessibility.close') }}" wire:click="$dispatch('closeChatDrawer')" class="cursor-pointer rounded-full p-1.5 transition-colors hover:bg-zinc-100 dark:hover:bg-zinc-800 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500"> <svg class="size-5"
                xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg> </button>
        <h3 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="text-[15px] font-semibold">{{__('wirechat::chat.group.info.heading.label')}}</h3>
    </section>
    {{-- Details --}}
    <header>

        {{-- Edit group form  --}}
        @if ($canEditGroupInfo)
            <div @dusk="edit_group_information_section" class="flex  flex-col items-center gap-5 py-5  px-4    ">

                {{-- Avatar --}}
                <section class="mx-auto items-center justify-center grid">
                    <div @dusk="edit_avatar_label" class="relative  h-32 w-32 overflow-clip mx-auto rounded-full has-focus-visible:ring-2 has-focus-visible:ring-primary-500">

                        <label wire:target="photo" wire:loading.class="cursor-not-allowed" for="{{ $this->wirechatElementId('photo') }}"
                            class=" cursor-pointer w-full h-full">
                            <x-wirechat::avatar wire:loading.class="cursor-not-allowed" group="{{ $isGroup }}"
                                :src="$cover_url" class="w-full h-full absolute inset-0" />
                        </label>
                        <input accept=".jpg,.jpeg,.png,.webp" wire:loading.attr="disabled" id="{{ $this->wirechatElementId('photo') }}"
                            wire:model="photo" dusk="add_photo_field" type="file" class="sr-only" aria-label="{{ __('wirechat::chat.accessibility.group_photo') }}">


                        @if (empty($cover_url))
                            {{-- penceil --}}
                            <label wire:target="photo" wire:loading.class="cursor-not-allowed"
                                wire:loading.class.remove="cursor-pointer" for="{{ $this->wirechatElementId('photo') }}"
                                class=" cursor-pointer bottom-0 inset-x-0 bg-gray-500/40 hover:bg-gray-500/80 dark:bg-white/40 dark:hover:bg-gray-700  transition-colors text-gray-600 flex items-center justify-center  absolute ">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                                    class="size-6  w-5 h-5">
                                    <path
                                        d="M21.731 2.269a2.625 2.625 0 0 0-3.712 0l-1.157 1.157 3.712 3.712 1.157-1.157a2.625 2.625 0 0 0 0-3.712ZM19.513 8.199l-3.712-3.712-12.15 12.15a5.25 5.25 0 0 0-1.32 2.214l-.8 2.685a.75.75 0 0 0 .933.933l2.685-.8a5.25 5.25 0 0 0 2.214-1.32L19.513 8.2Z" />
                                </svg>

                            </label>
                        @else
                            <button type="button" aria-label="{{ __('wirechat::chat.accessibility.delete_photo') }}" wire:target="photo,deletePhoto" wire:loading.attr="disabled"
                                class="disabled:cursor-not-allowed bottom-0 inset-x-0 bg-gray-500/40 hover:bg-gray-500/80 m-0 p-0 border-0  dark:bg-white/40  dark:hover:bg-gray-700 transition-colors  text-red-800 flex items-center justify-center  absolute "
                                wire:confirm="{{ __('wirechat::chat.group.info.actions.delete_photo.confirmation_message') }}" wire:click="deletePhoto">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" stroke="currentColor" class="size-6 w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                </svg>
                            </button>
                        @endif
                    </div>

                    @error('photo')
                        <span class="text-red-600 dark:text-red-400">{{ $message }}</span>
                    @enderror
                </section>


                {{-- Form --}}
                <div class="space-y-3 grid w-full overflow-x-hidden">

                    {{-- Form to update Group name  --}}
                    <form @dusk="edit_group_name_form" wire:submit="updateGroupName" x-data="wirechatGroupField"
                        class="grid grid-cols-[1.25rem_minmax(0,1fr)_1.25rem] items-center w-full gap-3 px-8">
                        @csrf

                        <span class="w-5 shrink-0" aria-hidden="true"></span>
                        <div class="min-w-0 grid h-auto">
                            <div x-show="!editing">
                                <h4 dusk="form_group_name_when_not_editing" class="font-medium  wrap-anywhere   whitespace-pre-line   text-2xl ">{{ $storedDetails['name'] ?? '' }} </h4>
                            </div>

                            <input x-ref="groupNameInput" x-cloak maxlength="120" x-bind:hidden="!editing" id="{{ $this->wirechatElementId('groupName') }}" type="text" aria-label="{{ __('wirechat::chat.group.info.inputs.name.label') }}"
                                wire:model='groupName'
                                @error('groupName') aria-invalid="true" aria-describedby="group-name-error-{{ $this->getId() }}" @enderror
                                class="resize-none text-2xl font-medium  border-0 px-0 py-0 py-0 border-b border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)]  bg-inherit dark:text-white w-full outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">


                            @error('groupName')
                                <p id="group-name-error-{{ $this->getId() }}" role="alert" class="text-red-600 dark:text-red-400 inline">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Right Side --}}
                        <span class="flex items-center justify-end">

                            <button type="button" aria-label="{{ __('wirechat::chat.accessibility.edit_group_name') }}" x-ref="editButton" @click="edit($refs.groupNameInput)" x-bind:hidden="editing">
                                {{-- pencil/edit --}}
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                                    class="size-6  w-5 h-5">
                                    <path
                                        d="M21.731 2.269a2.625 2.625 0 0 0-3.712 0l-1.157 1.157 3.712 3.712 1.157-1.157a2.625 2.625 0 0 0 0-3.712ZM19.513 8.199l-3.712-3.712-12.15 12.15a5.25 5.25 0 0 0-1.32 2.214l-.8 2.685a.75.75 0 0 0 .933.933l2.685-.8a5.25 5.25 0 0 0 2.214-1.32L19.513 8.2Z" />
                                </svg>

                            </button>

                            <button type="submit" x-cloak aria-label="{{ __('wirechat::chat.accessibility.save_group_name') }}" x-show="editing">
                                {{-- check/submit --}}
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                    fill="currentColor" class="bi bi-check-lg w-5 h-5" viewBox="0 0 16 16">
                                    <path
                                        d="M12.736 3.97a.733.733 0 0 1 1.047 0c.286.289.29.756.01 1.05L7.88 12.01a.733.733 0 0 1-1.065.02L3.217 8.384a.757.757 0 0 1 0-1.06.733.733 0 0 1 1.047 0l3.052 3.093 5.4-6.425z" />
                                </svg>
                            </button>

                        </span>

                    </form>

                    {{-- Members count --}}
                    <p class="mx-auto">  {{ __('wirechat::chat.group.info.labels.members') }} {{  $totalParticipants }} </p>

                </div>


                {{-- About --}}
                <section class="w-full px-8 py-5">
                    <div @dusk="edit_description_section" x-data="wirechatGroupField" @click.outside="editing=false"
                        class="grid grid-cols-[1.25rem_minmax(0,1fr)_1.25rem] gap-3 items-center">
                        <span aria-hidden="true"></span>

                        {{-- Left side input --}}
                        <span class="min-w-0">
                            <div x-show="!editing">
                                @if (blank($storedDetails['description'] ?? null))
                                    <p class="text-sm" style="color: var(--wirechat-primary-color)">{{ __('wirechat::chat.group.info.labels.add_description') }}  </p>
                                @else
                                    <p class="font-medium wrap-anywhere   whitespace-pre-line ">{{ $storedDetails['description'] }}
                                    </p>
                                @endif
                            </div>

                            <textarea x-ref="groupDescriptionInput" x-cloak maxlength="500" x-bind:hidden="!editing" id="{{ $this->wirechatElementId('description') }}" type="text" aria-label="{{ __('wirechat::chat.group.info.inputs.description.label') }}" wire:model.live.blur='description'
                                @error('description') aria-invalid="true" aria-describedby="group-description-error-{{ $this->getId() }}" @enderror
                                class="resize-none font-medium w-full border-0 px-0 py-0 py-0 border-b border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] bg-inherit dark:text-white w-full outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
                            </textarea>

                            @error('description')
                                <p id="group-description-error-{{ $this->getId() }}" role="alert" class="text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </span>

                        {{-- Right Side --}}
                        <span class="flex items-center justify-end">

                            <button type="button" aria-label="{{ __('wirechat::chat.accessibility.edit_description') }}" x-ref="editButton" @click="edit($refs.groupDescriptionInput)" x-bind:hidden="editing">
                                {{-- pencil/edit --}}
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                                    class="size-6  w-5 h-5">
                                    <path
                                        d="M21.731 2.269a2.625 2.625 0 0 0-3.712 0l-1.157 1.157 3.712 3.712 1.157-1.157a2.625 2.625 0 0 0 0-3.712ZM19.513 8.199l-3.712-3.712-12.15 12.15a5.25 5.25 0 0 0-1.32 2.214l-.8 2.685a.75.75 0 0 0 .933.933l2.685-.8a5.25 5.25 0 0 0 2.214-1.32L19.513 8.2Z" />
                                </svg>

                            </button>

                            <button type="button" x-cloak aria-label="{{ __('wirechat::chat.accessibility.save_description') }}" @click="finish()" x-show="editing">
                                {{-- check --}}
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                    fill="currentColor" class="bi bi-check-lg w-5 h-5" viewBox="0 0 16 16">
                                    <path
                                        d="M12.736 3.97a.733.733 0 0 1 1.047 0c.286.289.29.756.01 1.05L7.88 12.01a.733.733 0 0 1-1.065.02L3.217 8.384a.757.757 0 0 1 0-1.06.733.733 0 0 1 1.047 0l3.052 3.093 5.4-6.425z" />
                                </svg>
                            </button>




                        </span>

                    </div>
                </section>

            </div>
        @else
            {{-- Plain group information --}}
            <div @dusk="non_editable_group_information_section" class="flex  flex-col items-center gap-5 py-5 px-4  ">
                <x-wirechat::avatar group :src="$cover_url" class=" h-32 w-32 mx-auto" />
                <h4 dusk="group_name" class="font-medium  wrap-anywhere   whitespace-pre-line   text-2xl ">{{ $storedDetails['name'] ?? '' }} </h4>
                <p class="mx-auto">{{ __('wirechat::chat.group.info.labels.members') }}  {{ $totalParticipants }} </p>
                <p class="font-medium wrap-anywhere   whitespace-pre-line ">{{ $storedDetails['description'] ?? '' }} </p>
            </div>
        @endif


    </header>



    <x-wirechat::divider />

    {{-- Members section --}}
    <section class="my-4 text-left space-y-3">
        {{-- Actiion button to trigger opening members  modal --}}
        <x-wirechat::actions.open-modal component="wirechat.chat.group.members.list"
            conversation="{{ $conversation?->id }}" widget="{{ $this->isWidget() }}" :panel="$this->panel">
            {{-- Members count --}}
            <button class="cursor-pointer flex w-full justify-between items-center px-8 outline-hidden focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500">
                <span class="text-gray-600 dark:text-gray-300">{{ __('wirechat::chat.group.info.labels.members') }}  {{ $totalParticipants }}</span>
                {{-- Search icon --}}
                <span>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="size-6 w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                </span>
            </button>
        </x-wirechat::actions.open-modal>

        {{-- Add Members --}}
        @if ($canAddMembers)
            <x-wirechat::actions.open-modal component="wirechat.chat.group.members.add"
                conversation="{{ $conversation?->id }}" widget="{{ $this->isWidget() }}" :panel="$this->panel">
                <button @dusk="open_add_members_modal_button"
                    class="cursor-pointer w-full py-5 px-8 hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] outline-hidden focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 transition  flex gap-3 items-center">
                 <x-wirechat::icons.user-add class="size-5" />

                    <span>{{ __('wirechat::chat.group.info.actions.add_members.label') }}</span>
                </button>
            </x-wirechat::actions.open-modal>
        @endif

        @if ($canUseInviteLinks)
            <x-wirechat::actions.open-chat-drawer component="wirechat.chat.group.links.links"
                conversation="{{ $conversation?->id }}" widget="{{ $this->isWidget() }}" :panel="$this->panel">
                <button class="cursor-pointer w-full py-5 px-8 hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] outline-hidden focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 transition flex gap-3 items-center">
                  
                    <x-wirechat::icons.link class="size-5" />
                    <span>{{ __('wirechat::chat.group.info.actions.invite_via_link.label') }}</span>
                </button>
            </x-wirechat::actions.open-chat-drawer>
        @endif

        @if ($canManageJoinRequests)
            <x-wirechat::actions.open-chat-drawer component="wirechat.chat.group.join.requests"
                conversation="{{ $conversation?->id }}" widget="{{ $this->isWidget() }}" :panel="$this->panel">
                <button class="cursor-pointer w-full py-5 px-8 hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] outline-hidden focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 transition flex items-center justify-between gap-3">
                    <span class="flex items-center gap-3">
                        <x-wirechat::icons.user-clock class="size-6.7" />
                        <span>{{ __('wirechat::chat.group.join.requests.heading.label') }}</span>
                    </span>

                    <span dusk="group_info_join_requests_count" class="inline-flex min-w-10 items-center justify-center rounded-full bg-[var(--primary-600)] px-3 py-1 text-xs font-semibold text-white">
                        {{ $pendingJoinRequestsCount }}
                    </span>
                </button>
            </x-wirechat::actions.open-chat-drawer>
        @endif


    </section>

    <x-wirechat::divider />

    @include('wirechat::livewire.chat.partials.shared-media')
    <x-wirechat::divider />

    {{-- Footer section --}}
    <footer class="flex flex-col justify-start w-full">

        @if ($canDeleteGroup)
                <button wire:confirm="{{ __('wirechat::chat.group.info.actions.delete_group.confirmation_message') }}" wire:click="deleteGroup" wire:loading.attr="disabled" wire:target="deleteGroup"
                    class="cursor-pointer w-full py-5 px-8 hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] transition text-start space-y-2   gap-3   text-red-700 dark:text-red-400">
                    <div class="flex gap-3 items-center ">

                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor" class="size-6 w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                        </svg>
                        <span>{{ __('wirechat::chat.group.info.actions.delete_group.label') }}</span>
                    </div>

                    <p class="dark:text-white/60 text-sm text-gray-600">@lang('wirechat::chat.group.info.actions.delete_group.helper_text')</p>
                </button>
        @endif

        @if ($canManagePermissions)
            <div>

                <x-wirechat::actions.open-chat-drawer component='wirechat.chat.group.permissions'
                    conversation="{{ $conversation?->id }}" :panel="$this->panel" :widget="$this->isWidget()">
                    <button
                        class="cursor-pointer w-full py-5 px-8 hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] transition text-start space-y-2   gap-3   dark:text-white/90">
                        <div class="flex gap-3 items-center ">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke-width="1.5" stroke="currentColor" class="size-6 w-5 h-5 dark:text-gray-400">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M4.5 12a7.5 7.5 0 0 0 15 0m-15 0a7.5 7.5 0 1 1 15 0m-15 0H3m16.5 0H21m-1.5 0H12m-8.457 3.077 1.41-.513m14.095-5.13 1.41-.513M5.106 17.785l1.15-.964m11.49-9.642 1.149-.964M7.501 19.795l.75-1.3m7.5-12.99.75-1.3m-6.063 16.658.26-1.477m2.605-14.772.26-1.477m0 17.726-.26-1.477M10.698 4.614l-.26-1.477M16.5 19.794l-.75-1.299M7.5 4.205 12 12m6.894 5.785-1.149-.964M6.256 7.178l-1.15-.964m15.352 8.864-1.41-.513M4.954 9.435l-1.41-.514M12.002 12l-3.75 6.495" />
                            </svg>

                            <span>@lang('wirechat::chat.group.info.actions.group_permissions.label')</span>
                        </div>
                    </button>
                </x-wirechat::actions.open-chat-drawer>
            </div>
        @endif

        @if (! $authIsOwner)
            <button wire:confirm="{{ __('wirechat::chat.group.info.actions.exit_group.confirmation_message') }}" wire:click="exitConversation" wire:loading.attr="disabled" wire:target="exitConversation"
                class="cursor-pointer w-full py-5 px-8 hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] transition flex gap-3 items-center text-red-700 dark:text-red-400">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor"
                    class="bi bi-box-arrow-right w-5 h-5" viewBox="0 0 16 16">
                    <path fill-rule="evenodd"
                        d="M10 12.5a.5.5 0 0 1-.5.5h-8a.5.5 0 0 1-.5-.5v-9a.5.5 0 0 1 .5-.5h8a.5.5 0 0 1 .5.5v2a.5.5 0 0 0 1 0v-2A1.5 1.5 0 0 0 9.5 2h-8A1.5 1.5 0 0 0 0 3.5v9A1.5 1.5 0 0 0 1.5 14h8a1.5 1.5 0 0 0 1.5-1.5v-2a.5.5 0 0 0-1 0z" />
                    <path fill-rule="evenodd"
                        d="M15.854 8.354a.5.5 0 0 0 0-.708l-3-3a.5.5 0 0 0-.708.708L14.293 7.5H5.5a.5.5 0 0 0 0 1h8.793l-2.147 2.146a.5.5 0 0 0 .708.708z" />
                </svg>
                <span>@lang('wirechat::chat.group.info.actions.exit_group.label')</span>
            </button>
        @endif

    </footer>
</div>
