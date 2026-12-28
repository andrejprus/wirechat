{{-- The account bar under the chat list. Its own data comes from AuthIdentity. --}}
@if ($viewerIdentity)
    <footer x-on:wc-profile-updated.window="$wire.$refresh()"
        class="wc-shadow-top shrink-0 border-t border-zinc-100 px-2 py-2 dark:border-zinc-800" dusk="signed-in-account">
        {{-- Every settings window answers 404 without the panel's settings. Signing out alone is not a menu. --}}
        @if ($this->panel()->hasSettings() || $viewerIdentity['admin'])
            <x-wirechat::dropdown class="-mt-2! w-64!">
                <x-slot name="trigger">
                    <x-wirechat::button variant="plain" dusk="signed-in-account-menu" aria-expanded="false" x-bind:aria-expanded="open.toString()"
                        class="flex w-full min-w-0 cursor-pointer items-center gap-3 rounded-xl px-2 py-1.5 text-start transition-colors outline-hidden hover:bg-zinc-100/70 focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-zinc-800">
                        @include('app::settings.viewer-identity')
                        <x-wirechat::icons.chevron-up-bold class="size-4 shrink-0 text-zinc-500 dark:text-zinc-400" />
                    </x-wirechat::button>
                </x-slot>
                <x-slot name="content">
                    {{-- The bar has the address only when there is no @username. --}}
                    @if ($viewerIdentity['username'] && $viewerIdentity['email'])
                        <p class="mb-1 truncate border-b border-zinc-200 px-2 pt-1 pb-2 text-xs text-zinc-600 dark:border-zinc-700 dark:text-zinc-400"
                            dir="ltr" title="{{ $viewerIdentity['email'] }}" x-on:click.stop>{{ $viewerIdentity['email'] }}</p>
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
            <div class="flex items-center gap-3 py-1.5 ps-2">
                @include('app::settings.viewer-identity')
                <form method="POST" action="{{ route('logout') }}" data-wc-sign-out>
                    @csrf
                    <x-wirechat::button variant="icon" type="submit" dusk="signed-in-account-logout" aria-label="{{ __('app::auth.logout') }}" title="{{ __('app::auth.logout') }}">
                        <x-wirechat::settings-icon name="logout" />
                    </x-wirechat::button>
                </form>
            </div>
        @endif
    </footer>
@endif
