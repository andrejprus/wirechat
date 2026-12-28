<div id="new-chat-modal ">

    <div
        class="relative w-full h-96 max-h-[calc(100dvh-4rem)] mx-auto overflow-auto dark:border dark:border-zinc-800 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] dark:text-white px-5 sm:max-w-lg rounded-2xl">

        <header class=" sticky top-0 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] z-10 pt-3 pb-1">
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
                       wire:model.live.debounce='search' autocomplete="off"
                       placeholder="{{__('wirechat::new.chat.inputs.search.placeholder')}}"
                       class="wc-input w-full border-0 py-2 px-2 text-sm bg-transparent dark:bg-transparent outline-hidden focus:outline-hidden focus:ring-0 focus:shadow-none hover:ring-0" />

            </section>
        </header>

        {{-- Rows stick out by their own padding, so avatars line up with the title and the search field. --}}
        <div class="relative -mx-2">

            {{-- New Group button --}}
            @if ($canCreateGroup)

                {{-- Buton to trigger opening of new grop modal --}}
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
            <section wire:loading.delay.remove wire:target="search" class="my-4 grid">
                @if (count($users)!=0)

                    <ul class="overflow-auto flex flex-col">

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
                    @if ($ownAccountSearched)
                        <x-wirechat::empty-state icon="user" dusk="own_account_search">{{ __('wirechat::search.own_account') }}</x-wirechat::empty-state>
                    @elseif (!empty($search))

                        <x-wirechat::empty-state icon="users" dusk="people_search_empty" :title="__('wirechat::lists.none_found')" :hint="__('wirechat::search.people_hint')" />
                    @endif
                @endif

            </section>
        </div>
    </div>
</div>
