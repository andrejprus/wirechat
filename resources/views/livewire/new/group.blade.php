
<div x-data dusk="new_group_modal">
    <h2 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="sr-only">{{ __('wirechat::chats.actions.new_group.label') }}</h2>

    <div
        class="relative w-full h-[410px] border overflow-hidden  items-center justify-center border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] overflow-auto bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] dark:text-white sm:max-w-lg rounded-2xl">

        {{--  Group Details --}}
        <section x-show="$wire.showAddMembers==false"
            x-transition:enter="wc-enter"
            x-transition:enter-start="opacity-0 -translate-x-full" x-transition:enter-end="opacity-100 translate-x-0"
            x-transition:leave="wc-leave" x-transition:leave-start="opacity-100 translate-x-0"
            x-transition:leave-end="opacity-0 -translate-x-full"
            >

            <form wire:submit="validateDetails()" class="flex flex-col  h-full p-4">

                <header>

                    <div class="flex w-full items-center gap-4">

                        @if ($photoIsUpload)
                            <div class="relative  w-28 h-28 overflow-clip rounded-full">
                                <x-wirechat::avatar :src="! $errors->has('photo') && $photo->isPreviewable() ? $photo->temporaryUrl() : null" class="w-28 h-28" />
                                <x-wirechat::button
                                    variant="plain"
                                    aria-label="{{ __('wirechat::chat.accessibility.delete_photo') }}"
                                    class="bottom-0 inset-x-0 bg-white/40 text-red-800 flex items-center justify-center  absolute "
                                    wire:click="deletePhoto">
                                    <x-wirechat::glyph name="trash" bare class="size-6 w-5 h-5" stroke="1.5" />
                                </x-wirechat::button>
                            </div>
                        @else
                            <x-wirechat::label class="cursor-pointer rounded-full has-focus-visible:ring-2 has-focus-visible:ring-primary-500">
                                <x-wirechat::avatar wire:loading.class="animate-pulse" wire:target="photo" :group="true" class="w-28 h-28" />
                                <x-wirechat::input wire:model="photo" wire:loading.attr="disabled" wire:target="photo" dusk="add_photo_field" type="file" class="sr-only" aria-label="{{ __('wirechat::chat.accessibility.group_photo') }}" accept=".jpg,.jpeg,.png,.webp" />
                            </x-wirechat::label>
                        @endif

                        <div class="flex min-w-0 flex-1 flex-col gap-2">

                            <x-wirechat::label for="name">@lang('wirechat::new.group.inputs.name.label')</x-wirechat::label>

                            <x-wirechat::input id='name' type="text" wire:model='name' maxlength="120" autofocus placeholder="{{__('wirechat::new.group.inputs.name.placeholder') }}"
                                class="wc-input w-full rounded-lg border border-[var(--wc-light-border)] bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-[var(--wc-dark-border)] dark:text-white" />

                            @error('name')
                                <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                            @enderror

                        </div>


                    </div>

                    @error('photo')
                        <x-wirechat::field-error class="mt-2">{{ $message }}</x-wirechat::field-error>
                    @enderror

                </header>

                <div class="my-5">
                    <div class=" my-auto flex flex-col gap-y-2">

                        <x-wirechat::label class="my-2" for="description">@lang('wirechat::new.group.inputs.description.label')</x-wirechat::label>

                        <x-wirechat::textarea id='description' wire:model='description' maxlength="500" placeholder="{{__('wirechat::new.group.inputs.description.placeholder')}}" rows="4"
                            class="wc-textarea w-full resize-none p-2 rounded-lg border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] bg-inherit dark:text-white outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
                        </x-wirechat::textarea>


                        @error('description')
                            <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                        @enderror

                    </div>

                </div>

                <footer class="flex gap-4 justify-end mt-auto">
                    <x-wirechat::actions.close-modal>
                        <x-wirechat::button variant="plain" dusk="cancel_create_new_group_button" class="font-bold cursor-pointer hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] p-3 px-4 rounded-xl ">
                            <x-wirechat::glyph name="x" />
                            @lang('wirechat::new.group.actions.cancel.label')
                        </x-wirechat::button>
                    </x-wirechat::actions.close-modal>

                    <x-wirechat::button variant="plain" type="submit" ::disabled="!($wire.name?.trim()?.length)" wire:loading.attr="disabled" wire:target="photo,validateDetails" dusk="next_button"
                        ::class="{ 'cursor-not-allowed hover:bg-none dark:hover:bg-inherit opacity-70': !($wire.name?.trim()?.length) }"
                        class="font-bold cursor-pointer transition hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] p-3 px-4 rounded-xl ">
                        <x-wirechat::glyph name="next" :mirror="true" />
                        @lang('wirechat::new.group.actions.next.label')
                    </x-wirechat::button>
                </footer>
            </form>

        </section>

        {{-- Add members --}}
        <section dusk="add_members_section" x-cloak x-show="$wire.showAddMembers==true"
            x-transition:enter="wc-enter" x-transition:enter-start="opacity-0 translate-x-full"
            x-transition:enter-end="opacity-100 translate-x-0" x-transition:leave="wc-leave"
            x-transition:leave-start="opacity-100 translate-x-0" x-transition:leave-end="opacity-0 translate-x-full"
            class="px-7 relative h-full overflow-x-hidden ">

            <header class=" sticky top-0 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] z-10 py-2">
                <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 pb-2 [&>:first-child]:justify-self-start [&>:last-child]:justify-self-end">

                    <x-wirechat::button variant="plain" aria-label="{{ __('wirechat::chat.accessibility.back') }}" @click="$wire.showAddMembers=false"
                        class="p-2 ml-0 text-gray-600 dark:hover:bg-[var(--wc-dark-secondary)] dark:hover:text-white rounded-full hover:text-gray-800 hover:bg-[var(--wc-light-secondary)]">
                        <x-wirechat::icons.grp-arrow-left class="w-5 h-5" />
                    </x-wirechat::button>

                    <h3 class="text-sm text-center font-semibold "><span>@lang('wirechat::new.group.labels.add_members')</span> <span class="whitespace-nowrap">{{ $selectedMemberCount }} / {{ $maxGroupMembers }}</span></h3>

                    <x-wirechat::button
                        variant="plain"
                        wire:click="create"
                        wire:loading.attr="disabled"
                        wire:target='create'
                        class="p-2 disabled:cursor-not-allowed  ml-0 text-gray-600 cursor-pointer dark:text-gray-300 dark:hover:bg-[var(--wc-dark-secondary)] dark:hover:text-white rounded-full hover:text-gray-800 hover:bg-[var(--wc-light-secondary)]">
                        <x-wirechat::glyph name="check" />
                        @lang('wirechat::new.group.actions.create.label')

                    </x-wirechat::button>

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
                <section class="my-4 grid">
                    @if (count($users)!=0)
                        <ul class="overflow-auto flex flex-col">
                            @foreach ($userRows as [
                                    'user' => $user,
                                    'needsContact' => $needsContact,
                                ])
                                <li wire:key="new-group-users-{{ md5((string) $user['type']) }}-{{ $user['id'] }}" @class(['flex gap-2 items-center p-2', 'group cursor-pointer' => ! $needsContact, 'cursor-not-allowed opacity-60' => $needsContact])>

                                    <x-wirechat::button variant="plain"
                                        :wire:click="! $needsContact ? 'toggleMember('.json_encode((string) $user['id']).', '.json_encode($user['type']).')' : null"
                                        :aria-pressed="! $needsContact ? ($selectedMembers->contains(fn($member) => (string) $member->getKey() === (string) $user['id'] && $member->getMorphClass() === $user['type']) ? 'true' : 'false') : null"
                                        :aria-disabled="$needsContact ? 'true' : null"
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
                                    </x-wirechat::button>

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
