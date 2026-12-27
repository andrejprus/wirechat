@use("Wirechat\Wirechat\Facades\Wirechat")


<header class="sticky top-0 z-10 flex w-full flex-col gap-1.5 border-b border-zinc-100 bg-[var(--wc-light-primary)] px-4 py-3 dark:border-zinc-800 dark:bg-[var(--wc-dark-primary)]" dusk="header">


    {{-- heading/name and Icon --}}
    <section class="mb-1 flex items-center justify-between gap-3">

        @if (isset($heading))
            <div class="min-w-0 flex-1 text-left">
                <h2 class="truncate text-[1.4rem] font-bold text-zinc-900 dark:text-white"  dusk="heading">{{$heading}}</h2>
            </div>
        @endif



        <div class="flex shrink-0 items-center gap-x-1">



            {{-- Widget-Action:Redirect to home --}}
                        @if ($redirectToHomeAction && $homeUrl)
            <a aria-label="{{ __('wirechat::chat.accessibility.home') }}" id="{{ $this->wirechatElementId('redirect-button') }}" href="{{ $homeUrl }}" class="flex items-center hover:bg-zinc-50 dark:hover:bg-zinc-800 rounded-full p-2 px-2.5 transition-colors shrink-0">
                      <x-wirechat::icon
                                :icon="$this->listActionIcons['home']['icon']"
                                 default="wirechat::icons.home-01"
                                class="size-5.5"
                                :icon-attributes="$this->listActionIcons['home']['attributes']"
                            />
            </a>
            @endif

            {{-- Panel-action:Create Chat Action--}}
            @if ($createChatAction)
            <x-wirechat::actions.new-chat widget="{{$this->isWidget()}}" panel="{{$this->panel}}" >
                <button type="button" aria-label="{{ __('wirechat::chat.accessibility.new_chat') }}" id="{{ $this->wirechatElementId('open-new-chat-modal-button') }}" class="hover:bg-zinc-50 dark:hover:bg-zinc-800 rounded-full p-2 px-2.5 transition-colors shrink-0 flex  items-center outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
                         <x-wirechat::icon
                                :icon="$this->listActionIcons['create']['icon']"
                                default="wirechat::icons.message-plus-circle"
                                class="size-6"
                                :icon-attributes="$this->listActionIcons['create']['attributes']"
                            />
                    </button>
            </x-wirechat::actions.new-chat>
            @endif

            {{-- Header Actions --}}
            @if ($hasHeaderMenuActions)
            <div class="ml-auto my-auto flex items-center">
                <x-wirechat::dropdown align="right" width="48">
                    <x-slot name="trigger" class="size-8 flex items-center justify-center hover:bg-zinc-50 dark:hover:bg-zinc-800 rounded-full p-2 px-2.5 transition-colors shrink-0">
                        <button type="button" aria-label="{{ __('wirechat::chat.accessibility.more_options') }}" aria-expanded="false" x-bind:aria-expanded="open.toString()">
                               <x-wirechat::icon icon="wirechat::icons.ellipsis-vertical" class="size-7 " />
                         </button>
                    </x-slot>
                    <x-slot name="content">
                        {{-- Settings --}}
                        @if ($hasSettings)
                            <x-wirechat::actions.open-chats-drawer component="wirechat.chats.settings" widget="{{$this->isWidget()}}" panel="{{$this->panel}}">
                                <x-wirechat::dropdown-item icon="wirechat::icons.cog-6-tooth" id="{{ $this->wirechatElementId('open-settings-drawer-button') }}" dusk="open-settings-drawer-button">
                                    <span>{{ __('wirechat::chats.settings.actions.open.label') }}</span>
                                </x-wirechat::dropdown-item>
                            </x-wirechat::actions.open-chats-drawer>
                        @endif

                        {{-- Message Requests --}}
                       @if ($hasMessageRequests)
                        <x-wirechat::actions.open-chats-drawer component="wirechat.chats.requests" widget="{{$this->isWidget()}}" panel="{{$this->panel}}">
                                <x-wirechat::dropdown-item icon="wirechat::icons.user"  id="{{ $this->wirechatElementId('open-requests-drawer-button') }}">
                                <span>{{ __('wirechat::chats.requests.actions.open.label') }}</span>
                                    @if ($pendingMessageRequestsCount > 0)
                                        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-zinc-900 px-1.5 py-0.5 text-xs font-semibold text-white dark:bg-zinc-100 dark:text-zinc-900">
                                            {{ $pendingMessageRequestsCount }}
                                        </span>
                                    @endif
                            </x-wirechat::dropdown-item>
                        </x-wirechat::actions.open-chats-drawer>
                        @endif

                        {{-- New Group Action --}}
                        @if ($canCreateGroups)
                            <x-wirechat::actions.new-group widget="{{$this->isWidget()}}" panel="{{$this->panel}}">
                                    <x-wirechat::dropdown-item  dusk="open_new_group_modal_button_in_header" icon="wirechat::icons.untitledui-users-plus"  id="{{ $this->wirechatElementId('open-new-group-modal-button') }}">
                                            <span>{{ __('wirechat::chats.actions.new_group.label') }}</span>
                                    </x-wirechat::dropdown-item>
                            </x-wirechat::actions.new-group>
                        @endif
                    </x-slot>
                </x-wirechat::dropdown>

            </div>
            @endif


        </div>



    </section>

    {{-- Search input --}}
    @if ($chatsSearch)
        <section>
            <div class="flex items-center gap-1 rounded-full pl-3.5 pr-2 dark:bg-[var(--wc-dark-secondary)] bg-[var(--wc-light-secondary)] ring-primary-500/60 focus-within:ring-2">

                <label for="{{ $this->wirechatElementId('chats-search-field') }}" class="shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                        stroke="currentColor" class="size-4 text-zinc-500 dark:text-zinc-400">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                </label>

                <input aria-label="{{ __('wirechat::chat.accessibility.search_conversations') }}" id="{{ $this->wirechatElementId('chats-search-field') }}" name="chats_search" maxlength="100" type="search" wire:model.live.debounce.300ms='search'
                    placeholder="{{ __('wirechat::chats.inputs.search.placeholder')  }}" autocomplete="off"
                    class="wc-input min-w-0 flex-1 border-0 py-2 text-sm bg-transparent dark:bg-transparent dark:text-white outline-hidden focus:outline-hidden focus:ring-0 focus:shadow-none hover:ring-0">

                @if ($this->panel()->hasMessageSearch())
                    <button type="button" dusk="search-all-button" aria-label="{{ __('wirechat::chat.search.title') }}" title="{{ __('wirechat::chat.search.title') }}"
                        x-data x-on:click="$dispatch('wc-search-all', { q: $el.parentElement.querySelector('input').value })"
                        class="shrink-0 cursor-pointer rounded-full px-2 py-1 text-xs font-semibold text-primary-600 hover:bg-zinc-200 dark:text-primary-400 dark:hover:bg-zinc-700">{{ __('wirechat::chat.search.title') }}</button>
                @endif

                </div>

        </section>
    @endif

</header>
