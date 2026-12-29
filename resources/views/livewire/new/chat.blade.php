<div id="new-chat-modal ">

    <div x-data="wirechatResultTabs" x-bind:style="room()" x-bind:data-wc-short="short()"
        class="wc-people-window wc-people-elastic relative mx-auto dark:border dark:border-zinc-800 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] dark:text-white px-5 sm:max-w-lg rounded-2xl">

        <header class="pt-3 pb-1">
            <div class="flex justify-between items-center justify-between pb-2">

                <h3 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="text-lg font-semibold">{{__('wirechat::new.chat.labels.heading') }}</h3>

                <x-wirechat::actions.close-modal>
                    <x-wirechat::button
                        variant="plain"
                        dusk="close_modal_button"
                        aria-label="{{ __('wirechat::chat.accessibility.close') }}"
                        class="p-2  text-gray-600 hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] dark:hover:text-white rounded-full hover:text-gray-800 ">
                        <x-wirechat::glyph name="x" bare class="w-5 h-5 cursor-pointer" stroke="1.2" />
                    </x-wirechat::button>
                </x-wirechat::actions.close-modal>

            </div>

            <section
                class="flex items-center rounded-full px-2 bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-secondary)] ring-primary-500/60 focus-within:ring-2">
                <x-wirechat::input dusk="search_users_field" autofocus type="search" aria-label="{{ __('wirechat::new.chat.inputs.search.placeholder') }}" id="users-search-field"
                       wire:model.live.debounce.300ms='search' autocomplete="off" maxlength="100"
                       placeholder="{{__('wirechat::new.chat.inputs.search.placeholder')}}"
                       class="wc-input w-full border-0 py-2 px-2 text-sm bg-transparent dark:bg-transparent outline-hidden focus:outline-hidden focus:ring-0 focus:shadow-none hover:ring-0" />

            </section>

            @if ($hasGroups)
                <x-wirechat::tabs.tabs :label="__('wirechat::new.chat.tabs.label')" class="mt-3">
                    <x-wirechat::tabs.tab role="tab" id="{{ $this->getId() }}-people-tab" aria-controls="{{ $this->getId() }}-people" x-ref="peopleTab" dusk="new_chat_people_tab"
                        aria-selected="true" tabindex="0" x-bind:aria-selected="selected('people')" x-bind:tabindex="tab === 'people' ? 0 : -1"
                        x-on:click="show('people')" x-on:keydown.arrow-left.prevent="move('groups')" x-on:keydown.arrow-right.prevent="move('groups')"
                        class="min-h-10 aria-selected:bg-white aria-selected:text-zinc-900 aria-selected:shadow-xs dark:aria-selected:bg-zinc-800 dark:aria-selected:text-zinc-100">{{ $peopleTab }}</x-wirechat::tabs.tab>
                    <x-wirechat::tabs.tab role="tab" id="{{ $this->getId() }}-groups-tab" aria-controls="{{ $this->getId() }}-groups" x-ref="groupsTab" dusk="new_chat_groups_tab"
                        aria-selected="false" tabindex="-1" x-bind:aria-selected="selected('groups')" x-bind:tabindex="tab === 'groups' ? 0 : -1"
                        x-on:click="show('groups')" x-on:keydown.arrow-left.prevent="move('people')" x-on:keydown.arrow-right.prevent="move('people')"
                        class="min-h-10 aria-selected:bg-white aria-selected:text-zinc-900 aria-selected:shadow-xs dark:aria-selected:bg-zinc-800 dark:aria-selected:text-zinc-100">{{ $groupsTab }}</x-wirechat::tabs.tab>
                </x-wirechat::tabs.tabs>
            @endif
        </header>

        <div class="wc-people-scrolled relative -mx-2">

            @if ($canCreateGroup)

                <x-wirechat::actions.new-group widget="{{$this->isWidget()}}" panel="{{$this->panel}}">
                    <x-wirechat::button variant="plain" @dusk="open_new_group_modal_button"
                            class="flex items-center gap-3 my-3 rounded-xl p-2 w-full transition-colors hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
                    <span style=" color: var(--wc-brand-primary); " class="grid size-10 place-items-center bg-primary-500/10 rounded-full ">

                        <x-wirechat::icons.user-group class="w-5 h-5 !text-current dark:!text-current" />
                    </span>

                        <p class="dark:text-white">@lang('wirechat::new.chat.actions.new_group.label')</p>
                    </x-wirechat::button>
                </x-wirechat::actions.new-group>
            @endif
            <div wire:loading.delay wire:target="search" class="w-full"><x-wirechat::skeleton shape="rows" :count="4" /></div>
            <div wire:loading.delay.remove wire:target="search">
                <x-wirechat::tabs.content id="{{ $this->getId() }}-people" aria-labelledby="{{ $this->getId() }}-people-tab" x-bind:hidden="tab !== 'people'">
                    <section class="wc-people-results my-2">
                        @if (count($users)!=0)

                            <ul class="flex flex-col">

                                @foreach ($users as $key => $user)
                                    <li wire:key="user-{{ md5((string) $user['type']) }}-{{ $user['id'] }}"
                                        class="flex">
                                        <x-wirechat::button variant="plain"
                                            wire:click="createConversation({{ json_encode((string) $user['id']) }}, {{ json_encode($user['type']) }})" wire:loading.attr="disabled" wire:target="createConversation"
                                            class="flex w-full cursor-pointer group gap-2 items-center p-2 text-start rounded-lg outline-hidden focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500">

                                            <x-wirechat::avatar :src="$user['wirechat_avatar_url']" class="w-10 h-10"/>

                                            <span class="block min-w-0">
                                                <span class="block group-hover:underline transition-all truncate">
                                                    {{ $user['wirechat_name'] }}</span>

                                                <x-wirechat::person-about :subtitle="$user['wirechat_subtitle'] ?? null" :status="$user['presence'] ?? null" :text-status="$user['text_status'] ?? null" />
                                            </span>
                                        </x-wirechat::button>

                                    </li>
                                @endforeach

                            </ul>
                        @else
                            <x-wirechat::people-results :own="$ownAccountSearched" :none="$searched" />
                        @endif

                    </section>
                </x-wirechat::tabs.content>

                @if ($hasGroups)
                    <x-wirechat::tabs.content :active="false" id="{{ $this->getId() }}-groups" aria-labelledby="{{ $this->getId() }}-groups-tab" x-bind:hidden="tab !== 'groups'" x-bind:aria-hidden="tab !== 'groups'">
                        <section class="wc-people-results my-2">
                            @if ($groups !== [])
                                <ul class="flex flex-col">
                                    @foreach ($groups as $group)
                                        <li wire:key="group-{{ $group['id'] }}" class="flex">
                                            @if ($group['member'])
                                                <x-wirechat::button variant="plain" dusk="group_result"
                                                    wire:click="openGroup({{ json_encode((string) $group['id']) }})" wire:loading.attr="disabled" wire:target="openGroup"
                                                    class="flex w-full cursor-pointer group gap-2 items-center p-2 text-start rounded-lg outline-hidden focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500">
                                                    <x-wirechat::group-result :group="$group" />
                                                </x-wirechat::button>
                                            @else
                                                <x-wirechat::actions.open-modal component="wirechat.chat.group.join.public-lobby" :widget="$this->isWidget()" :panel="$this->panel" :arguments="['publicGroup' => $group['id']]" class="flex w-full">
                                                    <x-wirechat::button variant="plain" dusk="public_group_result"
                                                        class="flex w-full cursor-pointer group gap-2 items-center p-2 text-start rounded-lg outline-hidden focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500">
                                                        <x-wirechat::group-result :group="$group" />
                                                    </x-wirechat::button>
                                                </x-wirechat::actions.open-modal>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @elseif ($searched)
                                <x-wirechat::empty-state icon="users" dusk="group_search_empty" :title="__('wirechat::new.chat.groups.none_found')" />
                            @else
                                <x-wirechat::empty-state compact icon="users" :title="__('wirechat::new.chat.groups.hint')" />
                            @endif
                        </section>
                    </x-wirechat::tabs.content>
                @endif
            </div>
        </div>
    </div>
</div>
