
<div x-data dusk="new_group_modal">
    <h2 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="sr-only">{{ __('wirechat::chats.actions.new_group.label') }}</h2>

    <div
        @class(["relative w-full border overflow-hidden  items-center justify-center border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] overflow-auto bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] dark:text-white sm:max-w-lg max-h-[calc(100dvh-4rem)] rounded-2xl",'h-[490px]' => $passwordOffered, 'h-[410px]' => ! $passwordOffered])>

        @if ($createdInviteUrl)
            <section dusk="room_created" class="flex h-full flex-col gap-4 overflow-y-auto p-6 text-center">
                <h3 class="text-lg font-semibold">{{ __('wirechat::group_password.created') }}</h3>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::group_password.created_hint') }}</p>
                <p class="rounded-xl border border-dashed border-zinc-200 px-4 py-3 text-sm break-all dark:border-zinc-700">{{ $createdInviteUrl }}</p>

                <x-wirechat::actions.copy
                    :value="$createdInviteUrl"
                    :success-message="__('wirechat::chat.group.invite_link.messages.copied_success')"
                    :prompt-message="__('wirechat::chat.group.invite_link.messages.copy_prompt')"
                >
                    <x-wirechat::button full-width variant="outline" class="gap-2">
                        {{ __('wirechat::chat.group.invite_link.actions.copy_link.label') }}
                        <x-wirechat::icons.clipboard-document class="size-4" />
                    </x-wirechat::button>
                </x-wirechat::actions.copy>

                <x-wirechat::button variant="primary" class="mt-auto self-end" wire:click="openCreatedGroup" wire:loading.attr="disabled" wire:target="openCreatedGroup" dusk="open_created_group" icon="next" :icon-mirror="true">
                    {{ __('wirechat::group_password.open_group') }}
                </x-wirechat::button>
            </section>
        @else
        {{--  Group Details --}}
        <section x-show="$wire.showAddMembers==false && ! $wire.showCountries" class="h-full overflow-y-auto"
            x-transition:enter="wc-enter"
            x-transition:enter-start="opacity-0 -translate-x-full" x-transition:enter-end="opacity-100 translate-x-0"
            x-transition:leave="wc-leave" x-transition:leave-start="opacity-100 translate-x-0"
            x-transition:leave-end="opacity-0 -translate-x-full"
            >

            <form wire:submit="validateDetails()" class="flex min-h-full flex-col p-4">

                <header>

                    <div class="flex w-full items-center gap-4">

                        @if ($photoIsUpload)
                            <div class="relative  w-28 h-28 overflow-clip rounded-full">
                                <x-wirechat::avatar :group="true" :src="! $errors->has('photo') && $photo->isPreviewable() ? $photo->temporaryUrl() : null" class="w-28 h-28" />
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

                <div class="my-3">
                    <div class=" my-auto flex flex-col gap-y-2">

                        <x-wirechat::label class="my-2" for="description">@lang('wirechat::new.group.inputs.description.label')</x-wirechat::label>

                        <x-wirechat::textarea id='description' wire:model='description' maxlength="500" placeholder="{{__('wirechat::new.group.inputs.description.placeholder')}}" rows="{{ $countriesEnabled || $passwordOffered || $ageEnabled ? 2 : 4 }}"
                            class="wc-textarea w-full resize-none p-2 rounded-lg border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] bg-inherit dark:text-white outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
                        </x-wirechat::textarea>


                        @error('description')
                            <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                        @enderror

                        @if ($rulesEnabled)
                            <x-wirechat::label class="my-2" for="{{ $this->getId() }}-rules">{{ __('wirechat::group_rules.create_label') }}</x-wirechat::label>
                            <x-wirechat::textarea id="{{ $this->getId() }}-rules" wire:model="groupRules" rows="3" maxlength="{{ $rulesMaxLength }}" dusk="new_group_rules"
                                placeholder="{{ __('wirechat::group_rules.placeholder') }}"
                                class="wc-textarea w-full resize-y rounded-lg border-[var(--wc-light-border)] bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-[var(--wc-dark-border)] dark:text-white">
                            </x-wirechat::textarea>

                            @error('groupRules')
                                <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                            @enderror
                        @endif

                    </div>

                </div>

                @if ($encryptionOffered)
                    <div class="mb-3 flex items-start gap-3 rounded-lg border border-zinc-200 px-3 py-2 dark:border-zinc-700">
                        <x-wirechat::glyph name="lock" bare class="mt-0.5 size-5 shrink-0 text-primary-600 dark:text-primary-400" />
                        <span class="min-w-0 flex-1">
                            <x-wirechat::label for="group-encrypted" class="block text-sm font-medium">{{ __('wirechat::secret.group_option') }}</x-wirechat::label>
                            <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ __('wirechat::secret.group_option_help', ['count' => $encryptedLimit]) }}</span>
                        </span>
                        <x-wirechat::checkbox-switch id="group-encrypted" wire:model.live="encrypted" />
                    </div>
                @endif

                @if ($passwordOffered)
                    <div class="mb-3 flex flex-col gap-1">
                        <x-wirechat::label for="group-password">{{ __('wirechat::group_password.label') }}</x-wirechat::label>
                        <x-wirechat::input id="group-password" type="password" wire:model="password" maxlength="72" autocomplete="new-password" dusk="new_group_password"
                            class="wc-input w-full rounded-lg border border-[var(--wc-light-border)] bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-[var(--wc-dark-border)] dark:text-white" />

                        @error('password')
                            <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                        @enderror

                        @if ($sealedPassword !== null)
                            <div class="flex items-center justify-between gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                                <span>{{ __('wirechat::group_password.set') }}</span>
                                <x-wirechat::button variant="link" wire:click="removePassword" icon="x">{{ __('wirechat::group_password.remove') }}</x-wirechat::button>
                            </div>
                        @else
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('wirechat::group_password.optional') }}</p>
                        @endif
                    </div>
                @endif

                @if ($ageEnabled)
                    <div class="mb-3 flex flex-col gap-1">
                        <x-wirechat::label for="group-minimum-age">{{ __('wirechat::age.title') }}</x-wirechat::label>
                        <x-wirechat::select glyph="cake" :glyphs="['' => 'ban']" id="group-minimum-age" wire:model.live="minimumAge" dusk="new_group_minimum_age">
                            <option value="">{{ __('wirechat::age.none') }}</option>
                            @foreach ($ages as $age)
                                <option value="{{ $age }}">{{ __('wirechat::age.option', ['age' => $age]) }}</option>
                            @endforeach
                        </x-wirechat::select>

                        @error('minimumAge')
                            <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                        @enderror
                    </div>
                @endif

                @if ($countriesEnabled)
                    <x-wirechat::button variant="plain" wire:click="openCountries" dusk="choose_countries"
                        class="mb-3 flex w-full min-w-0 cursor-pointer items-center gap-3 rounded-lg border border-zinc-200 px-3 py-2 text-start outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:hover:bg-zinc-800">
                        <x-wirechat::glyph name="globe" bare class="size-5 shrink-0" />
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-medium">{{ __('wirechat::countries.title') }}</span>
                            <span class="block truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $countrySummary }}</span>
                        </span>
                    </x-wirechat::button>
                @endif

                <footer class="flex gap-4 justify-end mt-auto">
                    <x-wirechat::actions.close-modal>
                        <x-wirechat::button variant="plain" dusk="cancel_create_new_group_button" class="font-bold cursor-pointer hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] p-3 px-4 rounded-xl " icon="x">
                            @lang('wirechat::new.group.actions.cancel.label')
                        </x-wirechat::button>
                    </x-wirechat::actions.close-modal>

                    <x-wirechat::button variant="plain" type="submit" ::disabled="!($wire.name?.trim()?.length)" wire:loading.attr="disabled" wire:target="photo,validateDetails" dusk="next_button"
                        ::class="{ 'cursor-not-allowed hover:bg-none dark:hover:bg-inherit opacity-70': !($wire.name?.trim()?.length) }"
                        class="font-bold cursor-pointer transition hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] p-3 px-4 rounded-xl " icon="next" :icon-mirror="true">
                        @lang('wirechat::new.group.actions.next.label')
                    </x-wirechat::button>
                </footer>
            </form>

        </section>

        @if ($showCountries)
            <section dusk="countries_section" class="flex h-full flex-col gap-2 overflow-y-auto px-4 pb-4">
                <header class="sticky top-0 z-10 flex items-center justify-between gap-3 bg-[var(--wc-light-primary)] py-3 dark:bg-[var(--wc-dark-primary)]">
                    <h3 class="min-w-0 text-sm font-semibold">{{ __('wirechat::countries.title') }}</h3>
                    <x-wirechat::header-action wire:click="closeCountries" wire:loading.attr="disabled" wire:target="closeCountries" icon="check">
                        {{ __('wirechat::countries.done') }}
                    </x-wirechat::header-action>
                </header>

                @error('allowedCountries')
                    <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                @enderror

                <x-wirechat::country-picker :rows="$countryRows" :chosen="$chosenCountries" />
            </section>
        @endif

        {{-- Add members --}}
        <section dusk="add_members_section" x-cloak x-show="$wire.showAddMembers==true"
            x-transition:enter="wc-enter" x-transition:enter-start="opacity-0 translate-x-full"
            x-transition:enter-end="opacity-100 translate-x-0" x-transition:leave="wc-leave"
            x-transition:leave-start="opacity-100 translate-x-0" x-transition:leave-end="opacity-0 translate-x-full"
            class="px-7 relative h-full overflow-x-hidden ">

            <header class=" sticky top-0 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] z-10 py-2">
                <x-wirechat::header-grid>

                    <x-wirechat::back-button @click="$wire.showAddMembers=false" />

                    <h3 class="text-sm text-center font-semibold "><span>@lang('wirechat::new.group.labels.add_members')</span> <span class="whitespace-nowrap">{{ $selectedMemberCount }} / {{ $maxGroupMembers }}</span></h3>

                    <x-wirechat::header-action wire:click="create" wire:loading.attr="disabled" wire:target="create" icon="check">
                        @lang('wirechat::new.group.actions.create.label')
                    </x-wirechat::header-action>

                </x-wirechat::header-grid>

                <x-wirechat::member-limit-error>
                    @lang('wirechat::new.group.messages.members_limit_error', ['count' => $maxGroupMembers])
                </x-wirechat::member-limit-error>
                {{-- Search input --}}
                <section class="flex flex-wrap items-center px-0 border-b border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-secondary)]">
                    <x-wirechat::search-input :label="__('wirechat::new.group.inputs.search.placeholder')" id="users-search-field"
                        class="w-auto dark:bg-[var(--wc-dark-primary)] bg-[var(--wc-light-primary)] bg-none" />
                </section>


                <section class="  overflow-x-hidden my-2  ">
                    <x-wirechat::member-chips :members="$selectedMembers->all()"
                        remove-hover-class="hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)]" />
                </section>

                @if ($skippedMembers !== [])
                    <p class="py-2 text-xs text-zinc-500 dark:text-zinc-400" role="status" dusk="contact_list_skipped">
                        {{ __('wirechat::lists.skipped', ['names' => implode(', ', $skippedMembers)]) }}
                    </p>
                @endif

                @if ($this->panel()->hasMessageRequests())
                    <p class="py-2 text-xs text-zinc-500 dark:text-zinc-400" dusk="contacts_only_hint">
                        {{ __('wirechat::chat.group.add_members.messages.'.($this->panel()->hasGroupInvitations() ? 'contacts_only_hint_after_create' : 'contacts_only_hint')) }}
                    </p>
                @endif

            </header>


            {{-- Search --}}
            <div class="relative w-full">
                <div wire:loading.delay wire:target="search" class="w-full"><x-wirechat::skeleton shape="rows" :count="4" /></div>
                <section wire:loading.delay.remove wire:target="search" class="my-4 grid">
                    @if (count($users)!=0)
                        <ul class="overflow-auto flex flex-col">
                            @foreach ($userRows as [
                                    'user' => $user,
                                    'isSelected' => $isSelected,
                                    'needsContact' => $needsContact,
                                    'outsideLimits' => $outsideLimits,
                                    'limitLabel' => $limitLabel,
                                ])
                                <li wire:key="new-group-users-{{ md5((string) $user['type']) }}-{{ $user['id'] }}" @class(['flex gap-2 items-center p-2', 'group cursor-pointer' => ! $needsContact && ! $outsideLimits, 'cursor-not-allowed opacity-60' => $needsContact || $outsideLimits])>

                                    <x-wirechat::button variant="plain"
                                        :wire:click="! $needsContact && ! $outsideLimits ? 'toggleMember('.json_encode((string) $user['id']).', '.json_encode($user['type']).')' : null"
                                        :aria-pressed="! $needsContact && ! $outsideLimits ? ($isSelected ? 'true' : 'false') : null"
                                        :aria-disabled="$needsContact || $outsideLimits ? 'true' : null"
                                        @class(['flex gap-2 items-center w-full text-start rounded-lg outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500', 'cursor-pointer' => ! $needsContact && ! $outsideLimits, 'cursor-not-allowed' => $needsContact || $outsideLimits])>
                                        <x-wirechat::avatar  :src="$user['wirechat_avatar_url']" class="w-10 h-10" />

                                        <div class="min-w-0 flex-1">
                                            <p class="group-hover:underline transition-all truncate">
                                                {{ $user['wirechat_name'] }}</p>

                                            <x-wirechat::person-about :subtitle="$user['wirechat_subtitle'] ?? null" :status="$user['presence'] ?? null" :text-status="$user['text_status'] ?? null" />

                                            @if ($outsideLimits)
                                                <span class="text-sm text-gray-600 dark:text-gray-400">{{ $limitLabel }}</span>
                                            @elseif ($needsContact)
                                                <span class="text-sm text-gray-600 dark:text-gray-400">{{ __('wirechat::chat.group.add_members.messages.contacts_only_label') }}</span>
                                            @endif
                                        </div>

                                        <div class="ml-auto">
                                            <x-wirechat::selection-mark :selected="$isSelected" />
                                        </div>
                                    </x-wirechat::button>

                                </li>
                            @endforeach
                        </ul>
                    @else
                        @if ($ownAccountSearched)
                        <x-wirechat::empty-state icon="user" dusk="own_account_search">{{ __('wirechat::search.own_account') }}</x-wirechat::empty-state>
                        @elseif (!empty($search))
                        <x-wirechat::empty-state icon="users" dusk="people_search_empty" :title="__('wirechat::lists.none_found')" :hint="__('wirechat::search.people_hint')" />
                        @endif
                    @endif
                </section>
            </div>
        </section>
        @endif

    </div>
</div>
