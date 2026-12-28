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
            <x-wirechat::link aria-label="{{ __('wirechat::chat.accessibility.home') }}" id="{{ $this->wirechatElementId('redirect-button') }}" href="{{ $homeUrl }}" class="flex items-center hover:bg-zinc-50 dark:hover:bg-zinc-800 rounded-full p-2 px-2.5 transition-colors shrink-0">
                      <x-wirechat::icon
                                :icon="$this->listActionIcons['home']['icon']"
                                 default="wirechat::icons.home-01"
                                class="size-5.5"
                                :icon-attributes="$this->listActionIcons['home']['attributes']"
                            />
            </x-wirechat::link>
            @endif

            {{-- Panel-action:Create Chat Action--}}
            @if ($createChatAction)
            <x-wirechat::actions.new-chat widget="{{$this->isWidget()}}" panel="{{$this->panel}}" >
                <x-wirechat::button variant="plain" aria-label="{{ __('wirechat::chat.accessibility.new_chat') }}" id="{{ $this->wirechatElementId('open-new-chat-modal-button') }}" class="hover:bg-zinc-50 dark:hover:bg-zinc-800 rounded-full p-2 px-2.5 transition-colors shrink-0 flex  items-center outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
                         <x-wirechat::icon
                                :icon="$this->listActionIcons['create']['icon']"
                                default="wirechat::icons.message-plus-circle"
                                class="size-6"
                                :icon-attributes="$this->listActionIcons['create']['attributes']"
                            />
                    </x-wirechat::button>
            </x-wirechat::actions.new-chat>
            @endif

            {{-- Incoming message requests, only while some are waiting --}}
            @if ($pendingMessageRequestsCount > 0)
            <x-wirechat::actions.open-chats-drawer component="wirechat.chats.requests" widget="{{$this->isWidget()}}" panel="{{$this->panel}}">
                <x-wirechat::button variant="plain" aria-label="{{ __('wirechat::chats.requests.heading') }}: {{ $pendingMessageRequestsCount }}" title="{{ __('wirechat::chats.requests.heading') }}" id="{{ $this->wirechatElementId('header-requests-button') }}" dusk="header-requests-button" class="relative grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-zinc-700 outline-hidden transition-colors hover:bg-zinc-50 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-zinc-200 dark:hover:bg-zinc-800">
                    <x-wirechat::glyph name="inbox" class="me-0! size-6!" />
                    <span aria-hidden="true" class="wc-gradient absolute end-0 top-0.5 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-(--wc-primary-600) px-1.5 text-[11px] font-semibold leading-none tabular-nums text-white">{{ $pendingMessageRequestsCount }}</span>
                </x-wirechat::button>
            </x-wirechat::actions.open-chats-drawer>
            @endif

            {{-- Header Actions --}}
            @if ($hasHeaderMenuActions)
            <div class="ml-auto my-auto flex items-center">
                @if ($hasSingleHeaderMenuAction)
                <div x-data="wirechatDropdown" class="wc-single-action">
                    @include('wirechat::livewire.chats.partials.header-menu')
                </div>
                @else
                <x-wirechat::dropdown align="right" width="48">
                    <x-slot name="trigger" class="size-8 flex items-center justify-center hover:bg-zinc-50 dark:hover:bg-zinc-800 rounded-full p-2 px-2.5 transition-colors shrink-0">
                        <x-wirechat::button variant="plain" aria-label="{{ __('wirechat::chat.accessibility.more_options') }}" aria-expanded="false" x-bind:aria-expanded="open.toString()">
                               <x-wirechat::icon icon="wirechat::icons.ellipsis-vertical" class="size-7 " />
                         </x-wirechat::button>
                    </x-slot>
                    <x-slot name="content">
                        @include('wirechat::livewire.chats.partials.header-menu')
                    </x-slot>
                </x-wirechat::dropdown>
                @endif

            </div>
            @endif

            {{-- Nothing by default. A host can add this view. Beside a chat pane, that pane shows it. --}}
            @includeIf('wirechat::livewire.partials.account', ['panel' => $this->panel, 'widget' => $this->isWidget(), 'spot' => 'list', 'class' => $this->isWidget() ? '@3xl:hidden' : 'md:hidden'])

        </div>



    </section>

    {{-- Search input --}}
    @if ($chatsSearch)
        <section>
            <div class="flex items-center gap-1">
                <x-wirechat::label for="{{ $this->wirechatElementId('chats-search-field') }}" class="sr-only">{{ __('wirechat::chat.accessibility.search_conversations') }}</x-wirechat::label>
                <x-wirechat::search.field :label="__('wirechat::chat.accessibility.search_conversations')" :placeholder="__('wirechat::chats.inputs.search.placeholder')"
                    id="{{ $this->wirechatElementId('chats-search-field') }}" name="chats_search" wire:model.live.debounce.300ms="search" />

                @if ($this->panel()->hasMessageSearch())
                    <x-wirechat::shared.icon-button glyph="chat" :label="__('wirechat::chat.search.title')" dusk="search-all-button"
                        x-data x-on:click="$dispatch('wc-search-all', { q: $el.closest('section').querySelector('input').value })" />
                @endif
            </div>

        </section>
    @endif

</header>
