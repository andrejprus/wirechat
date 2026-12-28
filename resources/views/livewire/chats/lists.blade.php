<div class="flex min-h-full flex-col bg-zinc-50 text-zinc-900 dark:bg-zinc-900 dark:text-zinc-100">
    @include('wirechat::livewire.scripts')
    <header class="sticky top-0 z-10 flex items-center gap-2 border-b border-zinc-200 bg-zinc-50 px-3 py-3 dark:border-zinc-800 dark:bg-zinc-900">
        @if ($editing !== null)
            <x-wirechat::header-button wire:click="back" aria-label="{{ __('wirechat::lists.back') }}" title="{{ __('wirechat::lists.back') }}" dusk="contact-list-back">
                <x-wirechat::glyph name="previous" bare class="size-5 rtl:-scale-x-100" />
            </x-wirechat::header-button>
        @endif
        <h2 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="min-w-0 flex-1 truncate text-lg font-semibold">{{ __('wirechat::lists.title') }}</h2>
        <x-wirechat::header-button x-on:click="$wire.dispatch('closeChatListDrawer')" aria-label="{{ __('wirechat::chat.accessibility.close') }}">
            <x-wirechat::glyph name="x" bare class="size-5" />
        </x-wirechat::header-button>
    </header>

    <div class="space-y-4 p-3">
        @if ($editing === null && $lists->isNotEmpty())
            <ul class="divide-y divide-zinc-200 rounded-xl bg-white dark:divide-zinc-700 dark:bg-zinc-800">
                @foreach ($lists as $list)
                    <li wire:key="list-{{ $list->id }}">
                        <x-wirechat::info.row wire:click="open({{ $list->id }})" dusk="contact-list-{{ $list->id }}">
                            <x-wirechat::list-mark :icon="$list->icon" :colour="$list->colour" />
                            <span class="min-w-0 flex-1 truncate" dir="auto">{{ $list->name }}</span>
                            <span class="text-sm tabular-nums text-zinc-500 dark:text-zinc-400">{{ $list->members_count }}</span>
                        </x-wirechat::info.row>
                    </li>
                @endforeach
            </ul>
        @endif

        <form wire:submit="save" class="space-y-3 rounded-xl bg-white p-3 dark:bg-zinc-800">
            <x-wirechat::label for="{{ $this->getId() }}-name" class="block text-sm font-semibold">
                {{ __($editing === null ? 'wirechat::lists.new' : 'wirechat::lists.name') }}
            </x-wirechat::label>
            <x-wirechat::input type="text" id="{{ $this->getId() }}-name" wire:model="name" maxlength="{{ $nameLength }}" dir="auto" dusk="contact-list-name"
                placeholder="{{ __('wirechat::lists.name') }}"
                class="w-full rounded-lg border border-zinc-300 bg-transparent px-3 py-2 text-sm outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600" />
            @error('name')
                <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
            @enderror

            <div class="flex flex-wrap gap-1" role="group">
                @foreach ($icons as $choice)
                    <x-wirechat::header-button wire:click="chooseIcon('{{ $choice }}')" aria-pressed="{{ $icon === $choice ? 'true' : 'false' }}"
                        aria-label="{{ __('wirechat::lists.icon_choice', ['number' => $loop->iteration]) }}" wire:key="icon-{{ $choice }}"
                        @class(['bg-zinc-200 dark:bg-zinc-700' => $icon === $choice])>
                        <x-wirechat::list-mark :icon="$choice" :colour="$colour" />
                    </x-wirechat::header-button>
                @endforeach
            </div>
            <div class="flex flex-wrap gap-1" role="group">
                @foreach ($colours as $choice)
                    <x-wirechat::header-button wire:click="chooseColour('{{ $choice }}')" aria-pressed="{{ $colour === $choice ? 'true' : 'false' }}"
                        aria-label="{{ __('wirechat::lists.colour_choice', ['number' => $loop->iteration]) }}" wire:key="colour-{{ $choice }}"
                        @class(['bg-zinc-200 dark:bg-zinc-700' => $colour === $choice])>
                        <x-wirechat::list-mark icon="record" :colour="$choice" />
                    </x-wirechat::header-button>
                @endforeach
            </div>

            <x-wirechat::button type="submit" variant="primary" size="sm" icon="check" wire:loading.attr="disabled" wire:target="save" dusk="contact-list-save">
                {{ __($editing === null ? 'wirechat::lists.create' : 'wirechat::lists.save') }}
            </x-wirechat::button>
        </form>

        @if ($editing !== null)
            <section class="space-y-2 rounded-xl bg-white p-3 dark:bg-zinc-800" aria-label="{{ __('wirechat::lists.people') }}">
                <h3 class="text-sm font-semibold">{{ __('wirechat::lists.people') }}</h3>
                <x-wirechat::input type="search" wire:model.live.debounce.300ms="search" maxlength="100" dusk="contact-list-search"
                    placeholder="{{ __('wirechat::lists.search') }}" aria-label="{{ __('wirechat::lists.search') }}"
                    class="w-full rounded-lg border border-zinc-300 bg-transparent px-3 py-2 text-sm outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600" />
                @error('members')
                    <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                @enderror

                @foreach ($found as $key => $person)
                    <x-wirechat::info.row wire:key="found-{{ $key }}" wire:click="addPerson('{{ $key }}')" wire:loading.attr="disabled" wire:target="addPerson"
                        aria-label="{{ __('wirechat::lists.add_person', ['name' => $person->wirechat_name]) }}">
                        <x-wirechat::avatar :src="$person->wirechat_avatar_url" class="size-8" />
                        <span class="min-w-0 flex-1 truncate" dir="auto">{{ $person->wirechat_name }}</span>
                        <x-wirechat::glyph name="plus" />
                    </x-wirechat::info.row>
                @endforeach
                @if ($searching && $found->isEmpty())
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::lists.none_found') }}</p>
                @endif

                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($members as $member)
                        <li wire:key="member-{{ $member->id }}" class="flex items-center gap-3 py-2">
                            <x-wirechat::avatar :src="$member->peer->wirechat_avatar_url" class="size-8" />
                            <span class="min-w-0 flex-1 truncate" dir="auto">{{ $member->peer->wirechat_name }}</span>
                            <x-wirechat::header-button wire:click="removePerson({{ $member->id }})" wire:loading.attr="disabled" wire:target="removePerson"
                                aria-label="{{ __('wirechat::lists.remove_person', ['name' => $member->peer->wirechat_name]) }}"
                                title="{{ __('wirechat::lists.remove_person', ['name' => $member->peer->wirechat_name]) }}">
                                <x-wirechat::glyph name="x" bare class="size-4" />
                            </x-wirechat::header-button>
                        </li>
                    @empty
                        <li class="py-2 text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::lists.empty_members') }}</li>
                    @endforelse
                </ul>
            </section>

            @if ($offersGroup)
                <x-wirechat::actions.open-modal component="wirechat.new.group" :widget="$this->isWidget()" :panel="$this->panel"
                    :arguments="['contactList' => $editing]" wire:key="group-from-{{ $editing }}">
                    <x-wirechat::button variant="secondary" full-width icon="users" dusk="contact-list-group">{{ __('wirechat::lists.group') }}</x-wirechat::button>
                </x-wirechat::actions.open-modal>
            @endif

            <x-wirechat::button variant="danger" full-width icon="trash" wire:click="deleteList" wire:confirm="{{ __('wirechat::lists.delete_confirm') }}"
                data-wc-danger wire:loading.attr="disabled" wire:target="deleteList" dusk="contact-list-delete">
                {{ __('wirechat::lists.delete') }}
            </x-wirechat::button>
        @endif
    </div>
</div>
