{{-- Managing contact lists, in the window of the settings: the lists at the start, one of them beside. --}}
<x-wirechat::settings-page :title="__('wirechat::lists.title')" :title-id="'wc-title-'.$this->getId()" heading-dusk="contact-lists-heading" :home="true" data-wc-settings-wide>
    @include('wirechat::livewire.scripts')

    <div class="flex min-h-0 flex-1 border-t border-zinc-200 dark:border-zinc-800">
        <aside @class(['relative w-full shrink-0 flex-col gap-3 overflow-y-auto p-3 @3xl/wc-settings:flex @3xl/wc-settings:w-80 @3xl/wc-settings:border-e @3xl/wc-settings:border-zinc-200 dark:@3xl/wc-settings:border-zinc-800', 'flex' => ! $creating && $editing === null, 'hidden' => $creating || $editing !== null])>
            <div class="flex shrink-0 items-center gap-2">
                <x-wirechat::button variant="secondary" class="h-11" full-width icon="plus" wire:click="create" dusk="contact-list-new">{{ __('wirechat::lists.new') }}</x-wirechat::button>
                @if ($listCount > 0)
                    <x-wirechat::header-button class="size-11! shrink-0" wire:click="toggleSelecting" aria-pressed="{{ $selecting ? 'true' : 'false' }}" dusk="contact-list-select"
                        aria-label="{{ __($selecting ? 'wirechat::lists.cancel' : 'wirechat::lists.select') }}" title="{{ __($selecting ? 'wirechat::lists.cancel' : 'wirechat::lists.select') }}">
                        <x-wirechat::glyph :name="$selecting ? 'x' : 'select'" bare class="size-5 text-sky-600 dark:text-sky-400" />
                    </x-wirechat::header-button>
                @endif
            </div>

            @if ($listCount > 1)
                <x-wirechat::input type="search" wire:model.live.debounce.300ms="listSearch" maxlength="100" dusk="contact-list-find"
                    placeholder="{{ __('wirechat::lists.search_lists') }}" aria-label="{{ __('wirechat::lists.search_lists') }}" class="h-11 w-full min-w-0 rounded-lg border border-zinc-300 bg-transparent px-3 text-sm outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600" />
            @endif

            @if ($listCount === 0)
                <x-wirechat::empty-state icon="list">{{ __('wirechat::lists.no_lists') }}</x-wirechat::empty-state>
            @elseif ($matches === 0)
                <x-wirechat::empty-state icon="search" compact wire:loading.delay.remove wire:target="listSearch" role="status" :title="__('wirechat::lists.none_found')" />
            @endif

            <div wire:loading.delay wire:target="listSearch" class="w-full"><x-wirechat::skeleton shape="rows" :count="3" /></div>
            <ul wire:loading.delay.remove wire:target="listSearch" @if ($listing) wire:sort="sortList" @endif>
                @foreach ($rows as ['list' => $list, 'depth' => $depth])
                    <li wire:key="list-{{ $list->id }}" @if ($listing) wire:sort:item="{{ $list->id }}" @endif
                        @class(['ps-5' => $depth === 2, 'ps-10' => $depth === 3])>
                        @if ($selecting)
                            <x-wirechat::label class="flex min-h-14 cursor-pointer items-center gap-3 px-4">
                                <x-wirechat::checkbox wire:model.live="chosen" value="{{ $list->id }}" />
                                <x-wirechat::list-mark :icon="$list->icon" :colour="$list->colour" class="size-9!" />
                                <span class="min-w-0 flex-1 truncate" dir="auto">{{ $list->name }}</span>
                            </x-wirechat::label>
                        @else
                            <x-wirechat::info.row wire:click="edit({{ $list->id }})" dusk="contact-list-{{ $list->id }}" aria-current="{{ $editing === $list->id ? 'true' : 'false' }}"
                                wire:keydown.alt.up.prevent="moveList({{ $list->id }}, -1)" wire:keydown.alt.down.prevent="moveList({{ $list->id }}, 1)"
                                @class(['min-h-14 rounded-xl', 'bg-zinc-200/70 dark:bg-zinc-700/70' => $editing === $list->id])>
                                <x-wirechat::list-mark :icon="$list->icon" :colour="$list->colour" class="size-9!" />
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center gap-1">
                                        <span class="truncate" dir="auto">{{ $list->name }}</span>
                                        @if ($list->is_default)
                                            <span role="img" class="shrink-0 text-amber-500" aria-label="{{ __('wirechat::lists.is_default') }}" title="{{ __('wirechat::lists.is_default') }}"><x-wirechat::glyph name="star" bare class="size-3.5" /></span>
                                        @endif
                                    </span>
                                    <span class="block truncate text-xs text-zinc-500 dark:text-zinc-400">{{ __('wirechat::lists.chats_count', ['count' => $totals[$list->id]['chats']]) }}</span>
                                </span>
                                @if ($totals[$list->id]['unread'] > 0)
                                    <span class="wc-gradient inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-(--wc-primary-600) px-1.5 text-[11px] font-semibold leading-none tabular-nums text-white">
                                        <span class="sr-only">{{ __('wirechat::chat.accessibility.unread_count') }}</span>{{ $totals[$list->id]['unread'] }}
                                    </span>
                                @endif
                            </x-wirechat::info.row>
                        @endif
                    </li>
                @endforeach
            </ul>

            @if ($selecting)
                @error('members')
                    <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                @enderror
                <x-wirechat::button variant="secondary" full-width icon="link" wire:click="mergeChosen" wire:confirm="{{ __('wirechat::lists.merge_confirm') }}"
                    wire:loading.attr="disabled" wire:target="mergeChosen" :disabled="count((array) $this->chosen) < 2" dusk="contact-list-merge">{{ __('wirechat::lists.merge') }}</x-wirechat::button>
                <x-wirechat::button variant="danger" full-width icon="trash" wire:click="deleteChosen" wire:confirm="{{ __('wirechat::lists.delete_selected_confirm') }} {{ __('wirechat::lists.inner_up') }}" data-wc-danger
                    wire:loading.attr="disabled" wire:target="deleteChosen" :disabled="count((array) $this->chosen) < 1" dusk="contact-list-delete-selected">{{ __('wirechat::lists.delete_selected') }}</x-wirechat::button>
            @endif
        </aside>

        <div @class(['relative min-w-0 grow flex-col gap-4 overflow-y-auto p-4 @3xl/wc-settings:flex [&>:not(button)]:mx-auto [&>:not(button)]:w-full [&>:not(button)]:max-w-2xl', 'flex' => $creating || $editing !== null, 'hidden' => ! $creating && $editing === null])>
            <x-wirechat::button variant="link" wire:click="back" icon="previous" class="self-start @3xl/wc-settings:hidden" dusk="contact-list-back">{{ __('wirechat::lists.back') }}</x-wirechat::button>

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
                        <div wire:ignore popover="manual" x-ref="panel" x-effect="showPanel(iconsOpen)" x-on:keydown.escape.stop="closeIcons()"
                            class="wc-emoji-panel fixed inset-auto m-0 overflow-hidden rounded-xl border border-zinc-200 bg-[var(--wc-light-primary)] p-0 text-zinc-900 wc-shadow-raised [&:popover-open]:flex dark:border-zinc-700 dark:bg-[var(--wc-dark-primary)] dark:text-white">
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

                @if ($parents !== [])
                    <div class="flex flex-col gap-1.5">
                    <x-wirechat::label for="{{ $this->getId() }}-parent" class="text-sm">{{ __('wirechat::lists.parent') }}</x-wirechat::label>
                    <x-wirechat::select wire:model="parent" id="{{ $this->getId() }}-parent" dusk="contact-list-parent"
                        glyph="list">
                        <option value="">{{ __('wirechat::lists.top_level') }}</option>
                        @foreach ($parents as $row)
                            <option value="{{ $row['list']->id }}">{{ str_repeat('— ', $row['depth'] - 1) }}{{ $row['list']->icon }} {{ $row['list']->name }}</option>
                        @endforeach
                    </x-wirechat::select>
                    </div>
                @endif
                @error('parent')
                    <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                @enderror

                <x-wirechat::textarea wire:model="description" maxlength="{{ $descriptionLength }}" rows="2" dir="auto" dusk="contact-list-description"
                    placeholder="{{ __('wirechat::lists.description') }}" aria-label="{{ __('wirechat::lists.description') }}"
                    class="w-full resize-y rounded-lg border border-zinc-300 bg-transparent px-3 py-2 text-sm outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600" />
                @error('description')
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

                <x-wirechat::check wire:model="showsChip" dusk="contact-list-chip-shown">{{ __('wirechat::lists.show_chip') }}</x-wirechat::check>
                <x-wirechat::check wire:model="isDefault" dusk="contact-list-default">{{ __('wirechat::lists.make_default') }}</x-wirechat::check>

                <x-wirechat::button type="submit" variant="primary" full-width icon="check" wire:loading.attr="disabled" wire:target="save" dusk="contact-list-save">
                    {{ __($editing === null ? 'wirechat::lists.create' : 'wirechat::lists.save') }}
                </x-wirechat::button>
            </form>

            @if ($editing !== null)
                <section class="wc-settings-group shrink-0 overflow-hidden" aria-label="{{ __('wirechat::lists.actions') }}">
                    <p class="px-4 pt-4 pb-2 text-sm text-zinc-500 dark:text-zinc-400" role="status">
                        {{ __('wirechat::lists.chats_count', ['count' => $totals[$editing]['chats']]) }} ·
                        {{ __('wirechat::lists.unread_count', ['count' => $totals[$editing]['unread']]) }}
                        @if ($archive && $totals[$editing]['archived'] > 0)
                            · {{ __('wirechat::lists.archived_count', ['count' => $totals[$editing]['archived']]) }}
                        @endif
                    </p>
                    <x-wirechat::info.row wire:click="markAllRead" wire:confirm="{{ __('wirechat::lists.mark_read_confirm') }}{{ $hasInner ? ' '.__('wirechat::lists.inner_too') : '' }}" wire:loading.attr="disabled" dusk="contact-list-read-all">
                        <x-wirechat::glyph name="select" bare class="mx-2 size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <span>{{ __('wirechat::lists.mark_read') }}</span>
                    </x-wirechat::info.row>
                    <x-wirechat::info.row wire:click="muteAll(true)" wire:confirm="{{ __('wirechat::lists.confirm_all') }}{{ $hasInner ? ' '.__('wirechat::lists.inner_too') : '' }}" wire:loading.attr="disabled" dusk="contact-list-mute-all">
                        <x-wirechat::glyph name="bell-off" bare class="mx-2 size-5 shrink-0 text-amber-600 dark:text-amber-400" />
                        <span>{{ __('wirechat::lists.mute_all') }}</span>
                    </x-wirechat::info.row>
                    <x-wirechat::info.row wire:click="muteAll(false)" wire:confirm="{{ __('wirechat::lists.confirm_all') }}{{ $hasInner ? ' '.__('wirechat::lists.inner_too') : '' }}" wire:loading.attr="disabled" dusk="contact-list-unmute-all">
                        <x-wirechat::glyph name="bell" bare class="mx-2 size-5 shrink-0 text-sky-600 dark:text-sky-400" />
                        <span>{{ __('wirechat::lists.unmute_all') }}</span>
                    </x-wirechat::info.row>
                    @if ($archive)
                    <x-wirechat::info.row wire:click="archiveAll(true)" wire:confirm="{{ __('wirechat::lists.confirm_all') }}{{ $hasInner ? ' '.__('wirechat::lists.inner_too') : '' }}" wire:loading.attr="disabled" dusk="contact-list-archive-all">
                        <x-wirechat::glyph name="archive" bare class="mx-2 size-5 shrink-0 text-violet-600 dark:text-violet-400" />
                        <span>{{ __('wirechat::lists.archive_all') }}</span>
                    </x-wirechat::info.row>
                    <x-wirechat::info.row wire:click="archiveAll(false)" wire:confirm="{{ __('wirechat::lists.confirm_all') }}{{ $hasInner ? ' '.__('wirechat::lists.inner_too') : '' }}" wire:loading.attr="disabled" dusk="contact-list-unarchive-all">
                        <x-wirechat::glyph name="inbox" bare class="mx-2 size-5 shrink-0 text-pink-600 dark:text-pink-400" />
                        <span>{{ __('wirechat::lists.unarchive_all') }}</span>
                    </x-wirechat::info.row>
                    @endif
                    <x-wirechat::info.row wire:click="moveList({{ $editing }}, -1)" wire:loading.attr="disabled" dusk="contact-list-up">
                        <x-wirechat::glyph name="up" bare class="mx-2 size-5 shrink-0 text-zinc-500" />
                        <span>{{ __('wirechat::lists.move_up') }}</span>
                    </x-wirechat::info.row>
                    <x-wirechat::info.row wire:click="moveList({{ $editing }}, 1)" wire:loading.attr="disabled" dusk="contact-list-down">
                        <x-wirechat::glyph name="down" bare class="mx-2 size-5 shrink-0 text-zinc-500" />
                        <span>{{ __('wirechat::lists.move_down') }}</span>
                    </x-wirechat::info.row>
                    <x-wirechat::info.row wire:click="duplicate" wire:loading.attr="disabled" dusk="contact-list-duplicate">
                        <x-wirechat::glyph name="copy" bare class="mx-2 size-5 shrink-0 text-sky-600 dark:text-sky-400" />
                        <span>{{ __('wirechat::lists.duplicate') }}</span>
                    </x-wirechat::info.row>
                </section>

                <section class="wc-settings-group shrink-0 overflow-hidden" aria-label="{{ __('wirechat::lists.people') }}">
                    <div class="flex flex-col gap-3 p-4">
                        <h3 class="text-sm font-semibold">{{ __('wirechat::lists.people') }}</h3>
                        @error('members')
                            <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                        @enderror
                        @error('name')
                            <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                        @enderror
                        @if ($memberCount > 0)
                            <div class="flex flex-wrap gap-2">
                                <x-wirechat::input type="search" wire:model.live.debounce.300ms="memberSearch" maxlength="100" dusk="contact-list-member-search"
                                    placeholder="{{ __('wirechat::lists.filter_members') }}" aria-label="{{ __('wirechat::lists.filter_members') }}"
                                    class="h-11 grow basis-40 min-w-0 rounded-lg border border-zinc-300 bg-transparent px-3 text-sm outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600" />
                                <x-wirechat::select class="grow basis-36" :glyphs="['all' => 'users', 'unread' => 'chat', 'muted' => 'bell-off', 'archived' => 'archive']" wire:model.live="memberFilter" aria-label="{{ __('wirechat::lists.filter') }}" dusk="contact-list-member-filter">
                                    <option value="all">{{ __('wirechat::lists.all') }}</option>
                                    <option value="unread">{{ __('wirechat::lists.filter_unread') }}</option>
                                    <option value="muted">{{ __('wirechat::lists.filter_muted') }}</option>
                                    @if ($archive)
                                        <option value="archived">{{ __('wirechat::lists.filter_archived') }}</option>
                                    @endif
                                </x-wirechat::select>
                            </div>
                            <div class="flex min-h-7 flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                                <x-wirechat::button icon="select" variant="link" wire:click="pickShown" dusk="contact-list-pick-shown">{{ __('wirechat::lists.select_shown') }}</x-wirechat::button>
                                @if (count((array) $this->picked) > 0)
                                    <span class="text-zinc-500 dark:text-zinc-400">{{ __('wirechat::lists.picked', ['count' => count((array) $this->picked)]) }}</span>
                                    <x-wirechat::button icon="x" variant="link" wire:click="$set('picked', [])">{{ __('wirechat::lists.cancel') }}</x-wirechat::button>
                                @endif
                            </div>
                        @endif
                        @if (count((array) $this->picked) > 0)
                            <div class="flex flex-wrap items-center gap-2">
                                <x-wirechat::button variant="danger" size="sm" class="h-11" icon="trash" wire:click="removePicked" wire:confirm="{{ __('wirechat::lists.remove_selected_confirm') }}" data-wc-danger dusk="contact-list-remove-picked">{{ __('wirechat::lists.remove') }}</x-wirechat::button>
                                @if ($others->isNotEmpty())
                                    <x-wirechat::select class="grow basis-44" glyph="list" wire:model.live="target" aria-label="{{ __('wirechat::lists.choose_list') }}" dusk="contact-list-target">
                                        <option value="">{{ __('wirechat::lists.choose_list') }}</option>
                                        @foreach ($others as $other)
                                            <option value="{{ $other->id }}">{{ $other->icon }} {{ $other->name }}</option>
                                        @endforeach
                                    </x-wirechat::select>
                                    <x-wirechat::button variant="secondary" size="sm" class="h-11" icon="copy" wire:click="copyPicked(false)" :disabled="$this->target === ''" dusk="contact-list-copy-picked">{{ __('wirechat::lists.copy_to') }}</x-wirechat::button>
                                    <x-wirechat::button variant="secondary" size="sm" class="h-11" icon="forward" wire:click="copyPicked(true)" :disabled="$this->target === ''" dusk="contact-list-move-picked">{{ __('wirechat::lists.move_to') }}</x-wirechat::button>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div wire:loading.delay wire:target="memberSearch, memberFilter" class="w-full"><x-wirechat::skeleton shape="rows" :count="3" /></div>
                    <ul wire:loading.delay.remove wire:target="memberSearch, memberFilter" class="divide-y divide-zinc-200 border-t border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                        @forelse ($members as $member)
                            <li wire:key="member-{{ $member->id }}" class="flex min-h-14 items-center gap-3 px-4">
                                <x-wirechat::label class="flex min-w-0 flex-1 cursor-pointer items-center gap-3 self-stretch">
                                    <x-wirechat::checkbox wire:model.live="picked" value="{{ $member->id }}" aria-label="{{ __('wirechat::lists.select_person', ['name' => $member->peer->wirechat_name]) }}" />
                                    <x-wirechat::avatar :src="$member->peer->wirechat_avatar_url" class="size-9" />
                                    <span class="min-w-0 flex-1 truncate" dir="auto">{{ $member->peer->wirechat_name }}</span>
                                </x-wirechat::label>
                                @include('wirechat::livewire.chats.partials.list-member-state', ['state' => $states->get($member->peer_type.'|'.$member->peer_id)])
                                <x-wirechat::header-button wire:click="removePerson({{ $member->id }})" wire:loading.attr="disabled" wire:target="removePerson"
                                    aria-label="{{ __('wirechat::lists.remove_person', ['name' => $member->peer->wirechat_name]) }}"
                                    title="{{ __('wirechat::lists.remove_person', ['name' => $member->peer->wirechat_name]) }}">
                                    <x-wirechat::glyph name="x" bare class="size-4" />
                                </x-wirechat::header-button>
                            </li>
                        @empty
                            <li>
                                <x-wirechat::empty-state compact :icon="$memberCount === 0 ? 'users' : 'search'" :title="__($memberCount === 0 ? 'wirechat::lists.empty_members' : 'wirechat::lists.none_found')" />
                            </li>
                        @endforelse
                    </ul>
                </section>

                <section class="wc-settings-group shrink-0 overflow-hidden" aria-label="{{ __('wirechat::lists.add_people') }}">
                    <div class="flex flex-col gap-3 p-4">
                        <h3 class="text-sm font-semibold">{{ __('wirechat::lists.add_people') }}</h3>
                        <x-wirechat::input type="search" wire:model.live.debounce.300ms="search" maxlength="100" dusk="contact-list-search"
                            placeholder="{{ __('wirechat::lists.search') }}" aria-label="{{ __('wirechat::lists.search') }}" class="h-11 w-full min-w-0 rounded-lg border border-zinc-300 bg-transparent px-3 text-sm outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600" />
                        @if ($searching && $found->isEmpty())
                            <x-wirechat::empty-state icon="users" compact wire:loading.delay.remove wire:target="search" :title="__('wirechat::lists.none_found')" :hint="__('wirechat::search.people_hint')" />
                        @endif
                    </div>

                    <div wire:loading.delay wire:target="search" class="w-full"><x-wirechat::skeleton shape="rows" :count="3" /></div>
                    <ul wire:loading.delay.remove wire:target="search" class="max-h-60 overflow-y-auto">
                        @foreach ($found as $key => $person)
                            <li wire:key="found-{{ $key }}" class="flex min-h-14 items-center px-4">
                                <x-wirechat::label class="flex min-w-0 flex-1 cursor-pointer items-center gap-3 self-stretch">
                                    <x-wirechat::checkbox wire:model.live="adding" value="{{ $key }}" />
                                    <x-wirechat::avatar :src="$person->wirechat_avatar_url" class="size-9" />
                                    <span class="min-w-0 flex-1 truncate" dir="auto">{{ $person->wirechat_name }}</span>
                                </x-wirechat::label>
                            </li>
                        @endforeach
                    </ul>

                    @if (count((array) $this->adding) > 0)
                        <div class="p-4">
                            <x-wirechat::button variant="primary" full-width icon="plus" wire:click="addChosenPeople" wire:loading.attr="disabled" wire:target="addChosenPeople" dusk="contact-list-add">
                                {{ __('wirechat::lists.add_selected', ['count' => count((array) $this->adding)]) }}
                            </x-wirechat::button>
                        </div>
                    @endif
                </section>

                <section class="wc-settings-group shrink-0 overflow-hidden" aria-label="{{ __('wirechat::lists.group_chats') }}">
                    <div class="flex flex-col gap-3 p-4">
                        <h3 class="text-sm font-semibold">{{ __('wirechat::lists.group_chats') }}</h3>
                        @if ($groupCount > 0)
                            <x-wirechat::input type="search" wire:model.live.debounce.300ms="groupSearch" maxlength="100" dusk="contact-list-group-search"
                                placeholder="{{ __('wirechat::lists.search_groups') }}" aria-label="{{ __('wirechat::lists.search_groups') }}" class="h-11 w-full min-w-0 rounded-lg border border-zinc-300 bg-transparent px-3 text-sm outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600" />
                        @endif
                        @if (! $groupsFound)
                            <x-wirechat::empty-state icon="users" compact wire:loading.delay.remove wire:target="groupSearch" role="status" :title="__('wirechat::lists.no_groups')" />
                        @endif
                    </div>
                    <div wire:loading.delay wire:target="groupSearch" class="w-full"><x-wirechat::skeleton shape="rows" :count="3" /></div>
                    @if ($groups->isNotEmpty())
                        <ul wire:loading.delay.remove wire:target="groupSearch" class="max-h-60 overflow-y-auto border-t border-zinc-200 dark:border-zinc-700">
                            @foreach ($groups as $group)
                                <li wire:key="held-{{ $group['id'] }}" class="flex min-h-14 items-center gap-3 px-4">
                                    <x-wirechat::label class="flex min-w-0 flex-1 cursor-pointer items-center gap-3 self-stretch">
                                        <x-wirechat::checkbox wire:model.live="pickedGroups" value="{{ $group['id'] }}" aria-label="{{ __('wirechat::lists.select_person', ['name' => $group['name']]) }}" />
                                        <span class="grid size-9 shrink-0 place-items-center"><x-wirechat::glyph name="users" bare class="size-5 text-emerald-600 dark:text-emerald-400" /></span>
                                        <span class="min-w-0 flex-1 truncate" dir="auto">{{ $group['name'] }}</span>
                                    </x-wirechat::label>
                                    <x-wirechat::header-button wire:click="toggleGroup('{{ $group['id'] }}')" wire:loading.attr="disabled" wire:target="toggleGroup"
                                        aria-label="{{ __('wirechat::lists.remove_person', ['name' => $group['name']]) }}" title="{{ __('wirechat::lists.remove_person', ['name' => $group['name']]) }}">
                                        <x-wirechat::glyph name="x" bare class="size-4" />
                                    </x-wirechat::header-button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($otherGroups->isNotEmpty())
                        <ul wire:loading.delay.remove wire:target="groupSearch" class="max-h-60 overflow-y-auto border-t border-zinc-200 dark:border-zinc-700">
                            @foreach ($otherGroups as $group)
                                <li wire:key="group-{{ $group['id'] }}" class="flex min-h-14 items-center gap-3 px-4">
                                    <x-wirechat::label class="flex min-w-0 flex-1 cursor-pointer items-center gap-3 self-stretch">
                                        <x-wirechat::checkbox wire:model.live="pickedGroups" value="{{ $group['id'] }}" aria-label="{{ __('wirechat::lists.select_person', ['name' => $group['name']]) }}" />
                                        <span class="grid size-9 shrink-0 place-items-center"><x-wirechat::glyph name="users" bare class="size-5 text-zinc-500" /></span>
                                        <span class="min-w-0 flex-1 truncate" dir="auto">{{ $group['name'] }}</span>
                                    </x-wirechat::label>
                                    <x-wirechat::header-button wire:click="toggleGroup('{{ $group['id'] }}')" wire:loading.attr="disabled" wire:target="toggleGroup"
                                        aria-label="{{ __('wirechat::lists.add_person', ['name' => $group['name']]) }}" title="{{ __('wirechat::lists.add_person', ['name' => $group['name']]) }}">
                                        <x-wirechat::glyph name="plus" bare class="size-4" />
                                    </x-wirechat::header-button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($pickedGroupsIn + $pickedGroupsOut > 0)
                        <div class="flex flex-col gap-2 border-t border-zinc-200 p-4 dark:border-zinc-700">
                            @if ($pickedGroupsOut > 0)
                                <x-wirechat::button variant="primary" full-width icon="plus" wire:click="addPickedGroups" wire:loading.attr="disabled" wire:target="addPickedGroups" dusk="contact-list-add-groups">{{ __('wirechat::lists.add_selected', ['count' => $pickedGroupsOut]) }}</x-wirechat::button>
                            @endif
                            @if ($pickedGroupsIn > 0)
                                <x-wirechat::button variant="danger" full-width icon="trash" wire:click="removePickedGroups" wire:loading.attr="disabled" wire:target="removePickedGroups" data-wc-danger dusk="contact-list-remove-groups">{{ __('wirechat::lists.remove') }} ({{ $pickedGroupsIn }})</x-wirechat::button>
                            @endif
                        </div>
                    @endif
                </section>

                <div class="flex shrink-0 flex-col gap-2">
                    @if ($offersGroup)
                        <x-wirechat::actions.open-modal component="wirechat.new.group" :widget="$this->isWidget()" :panel="$this->panel"
                            :arguments="['contactList' => $editing]" wire:key="group-from-{{ $editing }}">
                            {{-- The window gives way to the dialog of the new group. --}}
                            <x-wirechat::button variant="secondary" full-width icon="users" dusk="contact-list-group" x-on:click="$wire.dispatch('closeChatListDrawer', { force: true })">{{ __('wirechat::lists.group') }}</x-wirechat::button>
                        </x-wirechat::actions.open-modal>
                    @endif

                    <x-wirechat::button variant="danger" full-width icon="trash" wire:click="deleteList" wire:confirm="{{ __($hasInner ? 'wirechat::lists.delete_keep_confirm' : 'wirechat::lists.delete_confirm') }}"
                        data-wc-danger wire:loading.attr="disabled" wire:target="deleteList" dusk="contact-list-delete">
                        {{ __($hasInner ? 'wirechat::lists.delete_keep' : 'wirechat::lists.delete') }}
                    </x-wirechat::button>
                    @if ($hasInner)
                        <x-wirechat::button variant="danger" full-width icon="trash" wire:click="deleteList(true)" wire:confirm="{{ __('wirechat::lists.delete_all_confirm') }}"
                            data-wc-danger wire:loading.attr="disabled" wire:target="deleteList" dusk="contact-list-delete-all">
                            {{ __('wirechat::lists.delete_all') }}
                        </x-wirechat::button>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-wirechat::settings-page>
