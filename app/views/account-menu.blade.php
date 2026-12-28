{{-- The signed-in account: the photo, which opens the account's actions. Its data comes from AuthIdentity. --}}
<div x-data x-on:wc-profile-updated.window="$wire.$refresh()" dusk="signed-in-account" class="flex shrink-0 items-center gap-1">
    @if ($viewerIdentity)
        {{-- Every settings window answers 404 without the panel's settings. Signing out alone is not a menu. --}}
        @if ($this->panel()->hasSettings() || $viewerIdentity['admin'])
            <x-wirechat::dropdown class="w-64!">
                <x-slot name="trigger">
                    <x-wirechat::button variant="plain" dusk="signed-in-account-menu" aria-expanded="false" x-bind:aria-expanded="open.toString()"
                        aria-label="{{ __('app::auth.signed_in_as') }} {{ $viewerIdentity['name'] }}" title="{{ $viewerIdentity['name'] }}"
                        class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full outline-hidden transition-colors hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-zinc-800">
                        @include('app::settings.viewer-photo')
                    </x-wirechat::button>
                </x-slot>
                <x-slot name="content">
                    <div class="mb-1 border-b border-zinc-200 px-2 pt-1 pb-2 dark:border-zinc-700" x-on:click.stop>
                        <p class="truncate text-sm font-semibold text-zinc-900 dark:text-white" dir="auto" title="{{ $viewerIdentity['name'] }}">{{ $viewerIdentity['name'] }}</p>
                        @if ($viewerIdentity['username'])
                            <p class="truncate text-xs text-zinc-600 dark:text-zinc-400" dir="ltr">{{ $viewerIdentity['username'] }}</p>
                        @endif
                        @if ($viewerIdentity['email'])
                            <p class="truncate text-xs text-zinc-600 dark:text-zinc-400" dir="ltr" title="{{ $viewerIdentity['email'] }}">{{ $viewerIdentity['email'] }}</p>
                        @endif
                    </div>
                    @if ($hasStatuses)
                        <x-wirechat::actions.open-chats-drawer component="wirechat.chats.status" :widget="$this->isWidget()" :panel="$this->panel" x-on:wc-status-ended="$wire.$refresh()">
                            <x-wirechat::dropdown-item dusk="signed-in-account-status">
                                {{-- A status with an emoji shows that as its picture. --}}
                                @if (! filled($ownStatus['emoji'] ?? null))
                                    <x-wirechat::glyph name="smile" bare class="size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                                @endif
                                @if ($ownStatus)
                                    <x-wirechat::user-status :status="$ownStatus" />
                                @else
                                    {{ __('wirechat::status.set') }}
                                @endif
                            </x-wirechat::dropdown-item>
                        </x-wirechat::actions.open-chats-drawer>
                    @endif
                    @if ($this->panel()->hasSettings())
                        @if ($viewerIdentity['editor'])
                            <x-wirechat::actions.open-chats-drawer :component="$viewerIdentity['editor']" :widget="$this->isWidget()" :panel="$this->panel" with-list>
                                <x-wirechat::dropdown-item dusk="signed-in-account-profile">
                                    <x-wirechat::settings-icon name="edit" class="size-4!" />
                                    {{ __('wirechat::chats.settings.edit_profile') }}
                                </x-wirechat::dropdown-item>
                            </x-wirechat::actions.open-chats-drawer>
                        @endif
                        <x-wirechat::actions.open-chats-drawer component="wirechat.chats.settings" :widget="$this->isWidget()" :panel="$this->panel">
                            <x-wirechat::dropdown-item icon="wirechat::icons.cog-6-tooth" dusk="signed-in-account-settings">
                                {{ __('wirechat::chats.settings.actions.open.label') }}
                            </x-wirechat::dropdown-item>
                        </x-wirechat::actions.open-chats-drawer>
                        {{-- The widget keeps the look of its host page. --}}
                        @unless ($this->isWidget())
                            <x-wirechat::actions.open-chats-drawer component="app.settings.chat-appearance" :panel="$this->panel" with-list>
                                <x-wirechat::dropdown-item dusk="signed-in-account-appearance">
                                    <x-wirechat::settings-icon name="appearance" class="size-4!" />
                                    {{ __('wirechat::chats.settings.appearance.heading') }}
                                </x-wirechat::dropdown-item>
                            </x-wirechat::actions.open-chats-drawer>
                        @endunless
                        <x-wirechat::actions.open-chats-drawer component="app.settings.language" :widget="$this->isWidget()" :panel="$this->panel" with-list>
                            <x-wirechat::dropdown-item dusk="signed-in-account-language">
                                <x-wirechat::settings-icon name="language" class="size-4!" />
                                {{ __('app::auth.language') }}
                            </x-wirechat::dropdown-item>
                        </x-wirechat::actions.open-chats-drawer>
                    @endif
                    @if ($viewerIdentity['admin'])
                        <x-wirechat::dropdown-link :href="$viewerIdentity['admin']" dusk="admin-link">
                            <x-wirechat::settings-icon name="shield" class="size-4!" />
                            {{ __('account::admin.link') }}
                        </x-wirechat::dropdown-link>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" data-wc-sign-out
                        class="mt-1 border-t border-zinc-200 pt-1 dark:border-zinc-700">
                        @csrf
                        <x-wirechat::button variant="plain" type="submit" dusk="signed-in-account-logout" class="wc-dropdown-item text-red-600! dark:text-red-400!">
                            <x-wirechat::settings-icon name="logout" class="size-4!" />
                            {{ __('app::auth.logout') }}
                        </x-wirechat::button>
                    </form>
                </x-slot>
            </x-wirechat::dropdown>
        @else
            @include('app::settings.viewer-photo')
            <form method="POST" action="{{ route('logout') }}" data-wc-sign-out>
                @csrf
                <x-wirechat::button variant="icon" type="submit" dusk="signed-in-account-logout" aria-label="{{ __('app::auth.logout') }}" title="{{ __('app::auth.logout') }}">
                    <x-wirechat::settings-icon name="logout" />
                </x-wirechat::button>
            </form>
        @endif
    @endif
</div>
