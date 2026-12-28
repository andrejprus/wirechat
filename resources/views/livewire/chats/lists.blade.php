{{-- Managing contact lists, in the window of the settings: the lists at the start, one of them beside. --}}
<x-wirechat::settings-page :title="__('wirechat::lists.title')" :title-id="'wc-title-'.$this->getId()" heading-dusk="contact-lists-heading" :home="true" class="[&>header]:mx-0! [&>header]:max-w-none!">
    @include('wirechat::livewire.scripts')

    <div class="flex min-h-0 flex-1 border-t border-zinc-200 dark:border-zinc-800">
        <aside @class(['w-full shrink-0 flex-col gap-3 overflow-y-auto p-3 md:flex md:w-72 md:border-e md:border-zinc-200 dark:md:border-zinc-800', 'flex' => ! $creating && $editing === null, 'hidden' => $creating || $editing !== null])>
            <x-wirechat::button variant="secondary" full-width icon="plus" wire:click="create" dusk="contact-list-new">{{ __('wirechat::lists.new') }}</x-wirechat::button>
            <ul>
                @foreach ($lists as $list)
                    <li wire:key="list-{{ $list->id }}">
                        <x-wirechat::info.row wire:click="edit({{ $list->id }})" dusk="contact-list-{{ $list->id }}" aria-current="{{ $editing === $list->id ? 'true' : 'false' }}"
                            @class(['rounded-xl', 'bg-zinc-200/70 dark:bg-zinc-700/70' => $editing === $list->id])>
                            <x-wirechat::list-mark :icon="$list->icon" :colour="$list->colour" />
                            <span class="min-w-0 flex-1 truncate" dir="auto">{{ $list->name }}</span>
                            <span class="text-sm tabular-nums text-zinc-500 dark:text-zinc-400">{{ $list->members_count }}</span>
                        </x-wirechat::info.row>
                    </li>
                @endforeach
            </ul>
        </aside>

        <div @class(['min-w-0 grow flex-col gap-4 overflow-y-auto p-4 md:flex', 'flex' => $creating || $editing !== null, 'hidden' => ! $creating && $editing === null])>
            <x-wirechat::button variant="link" wire:click="back" icon="previous" class="self-start md:hidden" dusk="contact-list-back">{{ __('wirechat::lists.back') }}</x-wirechat::button>

            <form wire:submit="save" class="wc-settings-group flex shrink-0 flex-col gap-4 overflow-visible! p-4">
                <x-wirechat::label for="{{ $this->getId() }}-name" class="text-sm font-semibold">
                    {{ __($editing === null ? 'wirechat::lists.new' : 'wirechat::lists.name') }}
                </x-wirechat::label>

                <div class="flex items-center gap-3">
                    <div class="relative shrink-0" x-data="wirechatListIcon" x-on:click.outside="iconsOpen = false" wire:key="icon-picker-{{ $editing ?? 'new' }}">
                        <x-wirechat::button variant="plain" x-ref="trigger" x-on:click="toggleIcons()" x-bind:aria-expanded="iconsOpen" dusk="contact-list-icon"
                            aria-label="{{ __('wirechat::lists.choose_icon') }}" title="{{ __('wirechat::lists.choose_icon') }}"
                            class="flex size-11 cursor-pointer items-center justify-center rounded-lg outline-hidden transition-transform hover:scale-105 focus-visible:ring-2 focus-visible:ring-primary-500">
                            <x-wirechat::list-mark :icon="$icon" :colour="$colour" class="!size-11 !text-2xl" />
                        </x-wirechat::button>
                        <div wire:ignore x-cloak x-show="iconsOpen" x-on:keydown.escape.stop="closeIcons()"
                            class="wc-popup wc-emoji-panel absolute start-0 top-13 z-30 flex h-80 w-[min(22rem,calc(100vw-4rem))] origin-top rounded-xl border border-zinc-200 bg-[var(--wc-light-primary)] wc-shadow-raised dark:border-zinc-700 dark:bg-[var(--wc-dark-primary)]">
                            @include('wirechat::livewire.chat.partials.emoji-catalog', ['pickerDusk' => 'contact-list-emoji'])
                        </div>
                    </div>
                    <x-wirechat::input type="text" id="{{ $this->getId() }}-name" wire:model="name" maxlength="{{ $nameLength }}" dir="auto" dusk="contact-list-name"
                        placeholder="{{ __('wirechat::lists.name') }}"
                        class="h-11 w-full min-w-0 rounded-lg border border-zinc-300 bg-transparent px-3 text-sm outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600" />
                </div>
                @error('name')
                    <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                @enderror
                @error('icon')
                    <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                @enderror

                <div class="grid grid-cols-7 justify-items-center gap-2" role="group">
                    @foreach ($colours as $choice)
                        <x-wirechat::button variant="plain" wire:click="chooseColour('{{ $choice }}')" wire:key="colour-{{ $choice }}"
                            aria-pressed="{{ $colour === $choice ? 'true' : 'false' }}" aria-label="{{ __('wirechat::lists.colour_choice', ['number' => $loop->iteration]) }}"
                            @class([
                                'flex size-9 cursor-pointer items-center justify-center rounded-full outline-hidden ring-inset focus-visible:ring-2 focus-visible:ring-primary-500',
                                'ring-2 ring-zinc-400 dark:ring-zinc-300' => $colour === $choice,
                            ])>
                            <span @class([
                                'size-6 rounded-full bg-gradient-to-br',
                                'from-zinc-400 to-zinc-600' => $choice === 'zinc',
                                'from-red-400 to-red-600' => $choice === 'red',
                                'from-amber-300 to-amber-600' => $choice === 'amber',
                                'from-emerald-400 to-emerald-600' => $choice === 'emerald',
                                'from-sky-400 to-sky-600' => $choice === 'sky',
                                'from-violet-400 to-violet-600' => $choice === 'violet',
                                'from-pink-400 to-pink-600' => $choice === 'pink',
                            ])></span>
                        </x-wirechat::button>
                    @endforeach
                </div>

                <x-wirechat::button type="submit" variant="primary" full-width icon="check" wire:loading.attr="disabled" wire:target="save" dusk="contact-list-save">
                    {{ __($editing === null ? 'wirechat::lists.create' : 'wirechat::lists.save') }}
                </x-wirechat::button>
            </form>

            @if ($editing !== null)
                <section class="wc-settings-group shrink-0 overflow-hidden" aria-label="{{ __('wirechat::lists.people') }}">
                    <div class="flex flex-col gap-3 p-4">
                        <h3 class="text-sm font-semibold">{{ __('wirechat::lists.people') }}</h3>
                        <x-wirechat::input type="search" wire:model.live.debounce.300ms="search" maxlength="100" dusk="contact-list-search"
                            placeholder="{{ __('wirechat::lists.search') }}" aria-label="{{ __('wirechat::lists.search') }}"
                            class="h-11 w-full rounded-lg border border-zinc-300 bg-transparent px-3 text-sm outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600" />
                        @error('members')
                            <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                        @enderror
                        @if ($searching && $found->isEmpty())
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::lists.none_found') }}</p>
                        @endif
                    </div>

                    <ul class="max-h-60 overflow-y-auto">
                        @foreach ($found as $key => $person)
                            <li wire:key="found-{{ $key }}">
                                <x-wirechat::info.row wire:click="addPerson('{{ $key }}')" wire:loading.attr="disabled" wire:target="addPerson"
                                    aria-label="{{ __('wirechat::lists.add_person', ['name' => $person->wirechat_name]) }}">
                                    <x-wirechat::avatar :src="$person->wirechat_avatar_url" class="size-9" />
                                    <span class="min-w-0 flex-1 truncate" dir="auto">{{ $person->wirechat_name }}</span>
                                    <x-wirechat::glyph name="plus" />
                                </x-wirechat::info.row>
                            </li>
                        @endforeach
                    </ul>

                    <ul class="divide-y divide-zinc-200 border-t border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                        @forelse ($members as $member)
                            <li wire:key="member-{{ $member->id }}" class="flex min-h-14 items-center gap-3 px-4">
                                <x-wirechat::avatar :src="$member->peer->wirechat_avatar_url" class="size-9" />
                                <span class="min-w-0 flex-1 truncate" dir="auto">{{ $member->peer->wirechat_name }}</span>
                                <x-wirechat::header-button wire:click="removePerson({{ $member->id }})" wire:loading.attr="disabled" wire:target="removePerson"
                                    aria-label="{{ __('wirechat::lists.remove_person', ['name' => $member->peer->wirechat_name]) }}"
                                    title="{{ __('wirechat::lists.remove_person', ['name' => $member->peer->wirechat_name]) }}">
                                    <x-wirechat::glyph name="x" bare class="size-4" />
                                </x-wirechat::header-button>
                            </li>
                        @empty
                            <li class="px-4 py-3 text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::lists.empty_members') }}</li>
                        @endforelse
                    </ul>
                </section>

                <div class="flex shrink-0 flex-col gap-2">
                    @if ($offersGroup)
                        <x-wirechat::actions.open-modal component="wirechat.new.group" :widget="$this->isWidget()" :panel="$this->panel"
                            :arguments="['contactList' => $editing]" wire:key="group-from-{{ $editing }}">
                            {{-- The window gives way to the dialog of the new group. --}}
                            <x-wirechat::button variant="secondary" full-width icon="users" dusk="contact-list-group" x-on:click="$wire.dispatch('closeChatListDrawer', { force: true })">{{ __('wirechat::lists.group') }}</x-wirechat::button>
                        </x-wirechat::actions.open-modal>
                    @endif

                    <x-wirechat::button variant="danger" full-width icon="trash" wire:click="deleteList" wire:confirm="{{ __('wirechat::lists.delete_confirm') }}"
                        data-wc-danger wire:loading.attr="disabled" wire:target="deleteList" dusk="contact-list-delete">
                        {{ __('wirechat::lists.delete') }}
                    </x-wirechat::button>
                </div>
            @endif
        </div>
    </div>
</x-wirechat::settings-page>
