
<div x-data dusk="new_group_modal">
    <h2 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="sr-only">{{ __('wirechat::chats.actions.new_group.label') }}</h2>

    <div
        class="relative w-full h-[410px] border overflow-hidden  items-center justify-center border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] overflow-auto bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] dark:text-white sm:max-w-lg rounded-2xl">

        {{--  Group Details --}}
        <section x-show="$wire.showAddMembers==false"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 -translate-x-full" x-transition:enter-end="opacity-100 translate-x-0"
            x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-x-0"
            x-transition:leave-end="opacity-0 -translate-x-full"
            >

            <form wire:submit="validateDetails()" class="flex flex-col  h-full p-4">

                <header>

                    <div class="flex w-full items-center gap-4">

                        @if ($photoIsUpload)
                            <div class="relative  w-28 h-28 overflow-clip rounded-full">
                                <x-wirechat::avatar :src="! $errors->has('photo') && $photo->isPreviewable() ? $photo->temporaryUrl() : null" class="w-28 h-28" />
                                <button
                                    type="button"
                                    aria-label="{{ __('wirechat::chat.accessibility.delete_photo') }}"
                                    class="bottom-0 inset-x-0 bg-white/40 text-red-800 flex items-center justify-center  absolute "
                                    wire:click="deletePhoto">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                        stroke-width="1.5" stroke="currentColor" class="size-6 w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                    </svg>
                                </button>
                            </div>
                        @else
                            <label class="cursor-pointer rounded-full has-focus-visible:ring-2 has-focus-visible:ring-primary-500">
                                <x-wirechat::avatar wire:loading.class="animate-pulse" wire:target="photo" :group="true" class="w-28 h-28" />
                                <input wire:model="photo" wire:loading.attr="disabled" wire:target="photo" dusk="add_photo_field" type="file" class="sr-only" aria-label="{{ __('wirechat::chat.accessibility.group_photo') }}" accept=".jpg,.jpeg,.png,.webp">
                            </label>
                        @endif

                        <div class="flex min-w-0 flex-1 flex-col gap-2">

                            <label for="name">@lang('wirechat::new.group.inputs.name.label')</label>

                            <input id='name' type="text" wire:model='name' maxlength="120" autofocus placeholder="{{__('wirechat::new.group.inputs.name.placeholder') }}"
                                class="wc-input w-full rounded-lg border border-[var(--wc-light-border)] bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-[var(--wc-dark-border)] dark:text-white">

                            <span class="text-red-600 dark:text-red-400 text-sm ">
                                @error('name')
                                    {{ $message }}
                                @enderror
                            </span>

                        </div>


                    </div>

                    <span class="text-red-600 dark:text-red-400 text-sm ">
                        @error('photo')
                            {{ $message }}
                        @enderror
                    </span>

                </header>

                <div class="my-5">
                    <div class=" my-auto flex flex-col gap-y-2">

                        <label class="my-2" for="description">@lang('wirechat::new.group.inputs.description.label')</label>

                        <textarea id='description' wire:model='description' maxlength="500" placeholder="{{__('wirechat::new.group.inputs.description.placeholder')}}" rows="4"
                            class="wc-textarea w-full resize-none p-2 rounded-lg border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] bg-inherit dark:text-white outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
                        </textarea>


                        <span class="text-red-600 dark:text-red-400 text-sm ">
                            @error('description')
                                {{ $message }}
                            @enderror
                        </span>

                    </div>

                </div>

                <footer class="flex gap-4 justify-end mt-auto">
                    <x-wirechat::actions.close-modal>
                        <button type="button" dusk="cancel_create_new_group_button" class="font-bold cursor-pointer hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] p-3 px-4 rounded-xl ">
                            <x-wirechat::glyph name="x" />
                            @lang('wirechat::new.group.actions.cancel.label')
                        </button>
                    </x-wirechat::actions.close-modal>

                    <button type="submit" :disabled="!($wire.name?.trim()?.length)" wire:loading.attr="disabled" wire:target="photo,validateDetails" dusk="next_button"
                        :class="{ 'cursor-not-allowed hover:bg-none dark:hover:bg-inherit opacity-70': !($wire.name?.trim()?.length) }"
                        class="font-bold cursor-pointer transition hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] p-3 px-4 rounded-xl ">
                        <x-wirechat::glyph name="next" :mirror="true" />
                        @lang('wirechat::new.group.actions.next.label')
                    </button>
                </footer>
            </form>

        </section>

        {{-- Add members --}}
        <section dusk="add_members_section" x-cloak x-show="$wire.showAddMembers==true"
            x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-x-full"
            x-transition:enter-end="opacity-100 translate-x-0" x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-x-0" x-transition:leave-end="opacity-0 translate-x-full"
            class="px-7 relative h-full overflow-x-hidden ">

            <header class=" sticky top-0 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] z-10 py-2">
                <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 pb-2 [&>:first-child]:justify-self-start [&>:last-child]:justify-self-end">

                    <button type="button" aria-label="{{ __('wirechat::chat.accessibility.back') }}" @click="$wire.showAddMembers=false"
                        class="p-2 ml-0 text-gray-600 dark:hover:bg-[var(--wc-dark-secondary)] dark:hover:text-white rounded-full hover:text-gray-800 hover:bg-[var(--wc-light-secondary)]">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor" class=" w-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                        </svg>

                    </button>

                    <h3 class="text-sm text-center font-semibold "><span>@lang('wirechat::new.group.labels.add_members')</span> <span class="whitespace-nowrap">{{ $selectedMemberCount }} / {{ $maxGroupMembers }}</span></h3>

                    <button
                        wire:click="create"
                        wire:loading.attr="disabled"
                        wire:target='create'
                        class="p-2 disabled:cursor-not-allowed  ml-0 text-gray-600 cursor-pointer dark:text-gray-300 dark:hover:bg-[var(--wc-dark-secondary)] dark:hover:text-white rounded-full hover:text-gray-800 hover:bg-[var(--wc-light-secondary)]">
                        <x-wirechat::glyph name="check" />
                        @lang('wirechat::new.group.actions.create.label')

                    </button>

                </div>

                <x-wirechat::member-limit-error>
                    @lang('wirechat::new.group.messages.members_limit_error', ['count' => $maxGroupMembers])
                </x-wirechat::member-limit-error>
                {{-- Search input --}}
                <section class="flex flex-wrap items-center px-0 border-b border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-secondary)]">
                    <x-wirechat::search-input :label="__('wirechat::new.group.inputs.search.placeholder')" id="users-search-field"
                        class="w-auto dark:bg-[var(--wc-dark-primary)] bg-[var(--wc-light-primary)] bg-none" />
                </section>


                <section class="  overflow-x-hidden my-2  ">
                    <ul
                    style="
                     -ms-overflow-style: none;
                     scrollbar-width: none;
                    "
                     class="flex w-full overflow-x-auto gap-3">

                        @if ($selectedMembers)

                            @foreach ($selectedMembers as $key => $member)
                                <x-wirechat::member-chip :member="$member" wire:key="selected-member-{{ md5($member->getMorphClass()) }}-{{ $member->getKey() }}"
                                    remove-hover-class="hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)]" />
                            @endforeach
                        @endif




                    </ul>
                </section>

                @if ($this->panel()->hasMessageRequests())
                    <p class="py-2 text-xs text-zinc-500 dark:text-zinc-400" dusk="contacts_only_hint">
                        {{ __('wirechat::chat.group.add_members.messages.'.($this->panel()->hasGroupInvitations() ? 'contacts_only_hint_after_create' : 'contacts_only_hint')) }}
                    </p>
                @endif

            </header>


            {{-- Search --}}
            <div class="relative w-full">
                {{-- <h5 class="text font-semibold text-gray-800 dark:text-gray-100">Recent Chats</h5> --}}
                <section class="my-4 grid">
                    @if (count($users)!=0)
                        <ul class="overflow-auto flex flex-col">
                            @foreach ($userRows as [
                                    'user' => $user,
                                    'needsContact' => $needsContact,
                                ])
                                <li wire:key="new-group-users-{{ md5((string) $user['type']) }}-{{ $user['id'] }}" @class(['flex gap-2 items-center p-2', 'group cursor-pointer' => ! $needsContact, 'cursor-not-allowed opacity-60' => $needsContact])>

                                    <button type="button"
                                        @if (! $needsContact) wire:click="toggleMember(@js((string) $user['id']), @js($user['type']))" aria-pressed="{{ $selectedMembers->contains(fn($member) => (string) $member->getKey() === (string) $user['id'] && $member->getMorphClass() === $user['type']) ? 'true' : 'false' }}" @else aria-disabled="true" @endif
                                        @class(['flex gap-2 items-center w-full text-start rounded-lg outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500', 'cursor-pointer' => ! $needsContact, 'cursor-not-allowed' => $needsContact])>
                                        <x-wirechat::avatar  src="{{ $user['wirechat_avatar_url'] }}" class="w-10 h-10" />

                                        <div class="min-w-0 flex-1">
                                            <p class="group-hover:underline transition-all truncate">
                                                {{ $user['wirechat_name'] }}</p>

                                            @if (filled($user['wirechat_subtitle'] ?? null))
                                                <p class="truncate text-sm text-gray-500 dark:text-gray-400">
                                                    {{ $user['wirechat_subtitle'] }}</p>
                                            @endif
                                            <x-wirechat::person-status :status="$user['presence'] ?? null" />

                                            @if ($needsContact)
                                                <span class="text-sm text-gray-600 dark:text-gray-400">{{ __('wirechat::chat.group.add_members.messages.contacts_only_label') }}</span>
                                            @endif
                                        </div>

                                        <div class="ml-auto">
                                            <x-wirechat::selection-mark :selected="$selectedMembers->contains(fn($member) => (string) $member->getKey() === (string) $user['id'] && $member->getMorphClass() === $user['type'])" />
                                        </div>
                                    </button>

                                </li>
                            @endforeach
                        </ul>
                    @else
                        @if (!empty($search))
                        <span class="m-auto">@lang('wirechat::new.group.messages.empty_search_result')</span>
                        @endif
                    @endif
                </section>
            </div>
        </section>

    </div>
</div>
