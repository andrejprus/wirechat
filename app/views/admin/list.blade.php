<div class="flex min-w-0 flex-col gap-4">
    @isset($before)
        @include($before)
    @endisset

    <div class="flex min-w-0 flex-col gap-3">
        <div class="flex min-w-0 flex-col gap-2 px-4 @2xl:flex-row @2xl:items-center">
            <div class="min-w-0 @2xl:min-w-56 @2xl:flex-1">
                @include('app::admin.search', ['label' => $searchLabel])
            </div>
            <div class="flex min-w-0 items-center gap-2">
                <x-wirechat::field :label="__('account::usercard.sort')" :icon="$fieldGlyphs['sort'] ?? 'sliders'" class="min-w-0 flex-1 flex-row items-center @2xl:flex-initial [&>span]:whitespace-nowrap @max-md:[&>span]:sr-only">
                    <x-wirechat::select glyph="sliders" :glyphs="$sortGlyphs ?? []" wire:model.live="sort">
                        @foreach ($sorts as $value => $option)
                            <option value="{{ $value }}">{{ $option }}</option>
                        @endforeach
                    </x-wirechat::select>
                </x-wirechat::field>
            </div>
        </div>

        @if ($fields)
            <x-wirechat::disclosure :title="__('account::lists.filters')" icon="sliders" :count="$applied" :open="$applied > 0" wire:key="list-filters">
                <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,11rem),1fr))] gap-3 [&_label>span]:truncate">
                    @foreach ($fields as $name => $field)
                        <x-wirechat::field :label="$field['label']" :icon="$filterIcons[$name]['glyph'] ?? 'info'" title="{{ $field['label'] }}" wire:key="filter-{{ $name }}">
                            @if ($field['type'] === 'select')
                                <x-wirechat::select :glyph="$filterIcons[$name]['glyph'] ?? 'sliders'" :glyphs="$filterIcons[$name]['choices'] ?? $adminGlyphs" wire:model.live="filters.{{ $name }}">
                                    <option value="">{{ __('account::moderation.filters.all') }}</option>
                                    @foreach ($field['options'] as $value => $option)
                                        <option value="{{ $value }}">{{ $option }}</option>
                                    @endforeach
                                </x-wirechat::select>
                            @else
                                <x-wirechat::input type="{{ $field['type'] }}" wire:model.live.debounce="filters.{{ $name }}" min="0" maxlength="100" class="wc-input" />
                            @endif
                        </x-wirechat::field>
                    @endforeach
                </div>
            </x-wirechat::disclosure>
        @endif

        <x-wirechat::disclosure :title="__('account::lists.views')" icon="list" wire:key="list-views">
            @if ($columns)
                <fieldset class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,10rem),1fr))] gap-x-4 gap-y-1 [&_label>span]:truncate">
                    <legend class="mb-2 text-sm text-zinc-500 dark:text-zinc-400"><x-wirechat::glyph :name="$sectionGlyphs['hidden_columns'] ?? 'sliders'" />{{ __('account::lists.hide_columns') }}</legend>
                    @foreach ($columns as $column => $label)
                        <div class="min-w-0" title="{{ $label }}"><x-wirechat::check value="{{ $column }}" :icon="$columnGlyphs[$column] ?? 'info'" wire:model.live="hidden">{{ $label }}</x-wirechat::check></div>
                    @endforeach
                </fieldset>
            @endif
            @if ($views)
                <ul class="wc-bar">
                    @foreach ($views as $id => $name)
                        <li wire:key="view-{{ $id }}" class="flex items-center gap-1">
                            <x-wirechat::button size="sm" icon="list" wire:click="applyView({{ $id }})" dir="auto">{{ $name }}</x-wirechat::button>
                            <x-wirechat::button variant="icon" icon="edit" wire:click="editView({{ $id }})" aria-label="{{ __('account::lists.edit_view', ['name' => $name]) }}" title="{{ __('account::lists.edit_view', ['name' => $name]) }}"></x-wirechat::button>
                            <x-wirechat::button variant="icon" icon="trash" wire:click="deleteView({{ $id }})" aria-label="{{ __('account::lists.delete_view', ['name' => $name]) }}" title="{{ __('account::lists.delete_view', ['name' => $name]) }}"></x-wirechat::button>
                        </li>
                    @endforeach
                </ul>
            @endif
            <form wire:submit="saveView" class="flex min-w-0 flex-col gap-2 @2xl:flex-row @2xl:items-end">
                <div class="w-full min-w-0 @2xl:max-w-xs">
                    @include('app::admin.field', ['name' => 'viewName', 'label' => __('account::lists.view_name'), 'long' => false])
                </div>
                <div class="wc-bar">
                    <x-wirechat::button type="submit" size="sm" :variant="$editingView ? 'primary' : 'default'" icon="check" wire:loading.attr="disabled" class="min-h-10">{{ $editingView ? __('account::lists.save_changes') : __('account::lists.save_view') }}</x-wirechat::button>
                    @if ($editingView)
                        <x-wirechat::button size="sm" icon="plus" class="min-h-10" wire:click="saveViewAsNew" wire:loading.attr="disabled">{{ __('account::lists.save_as_new') }}</x-wirechat::button>
                        <x-wirechat::button size="sm" icon="x" class="min-h-10" wire:click="cancelView">{{ __('account::announcements.cancel') }}</x-wirechat::button>
                    @endif
                </div>
            </form>
        </x-wirechat::disclosure>
    </div>

    <x-wirechat::card flush class="overflow-clip">
        @if (($bulkActions && $rows) || $narrowed)
            <div class="wc-bar m-0 min-h-14 border-b border-zinc-200 px-4 py-2 text-sm dark:border-zinc-800">
                @if ($bulkActions && $rows)
                    <x-wirechat::button size="sm" variant="subtle" icon="select" class="-ms-2 px-2!" wire:click="selectPage">{{ __('account::lists.select_page') }}</x-wirechat::button>
                @endif
                @if ($bulkActions && $this->selected)
                    <span role="status" class="font-semibold"><x-wirechat::glyph :name="$fieldGlyphs['selected'] ?? 'select'" />{{ __('account::lists.selected', ['count' => count($this->selected)]) }}</span>
                    <x-wirechat::button size="sm" variant="subtle" icon="x" wire:click="clearSelection">{{ __('account::lists.clear') }}</x-wirechat::button>
                    @foreach ($bulkActions as $action => $bulk)
                        <x-wirechat::button wire:key="bulk-{{ $action }}" size="sm" :variant="($bulk['danger'] ?? false) ? 'danger' : 'default'" :icon="$bulk['icon']" wire:click="bulk('{{ $action }}')" :data-wc-danger="($bulk['danger'] ?? false) ?: null" wire:loading.attr="disabled"
                            wire:confirm="{{ __('account::lists.confirm_bulk', ['action' => $bulk['label']]) }}">{{ $bulk['label'] }}</x-wirechat::button>
                    @endforeach
                @endif
                @if ($narrowed)
                    <x-wirechat::button size="sm" variant="subtle" icon="x" class="ms-auto" wire:click="clearFilters">{{ __('account::lists.clear') }}</x-wirechat::button>
                @endif
            </div>
        @endif

        <div wire:loading.delay wire:target="{{ $loadingTargets }}" class="w-full">
            <x-wirechat::skeleton shape="table" :count="6" />
        </div>

        @if ($rows)
            <div class="wc-table-wrap" wire:loading.delay.remove wire:target="{{ $loadingTargets }}">
                <table class="wc-table" role="table" style="{{ $columnPictures ?? '' }}">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th role="columnheader" scope="col" class="wc-table-main"><span class="inline-flex items-center gap-1.5"><x-wirechat::glyph :name="$recordGlyph ?? 'list'" flush />{{ __('account::lists.record') }}</span></th>
                            @foreach ($shown as $column => $label)
                                <th role="columnheader" scope="col" wire:key="head-{{ $column }}"><span class="inline-flex items-center gap-1.5"><x-wirechat::glyph :name="$columnGlyphs[$column] ?? 'info'" flush />{{ $label }}</span></th>
                            @endforeach
                            <th role="columnheader" scope="col" class="wc-table-actions" title="{{ __('account::lists.actions') }}"><span class="flex justify-center"><x-wirechat::glyph :name="$actionsGlyph" flush /><span class="sr-only">{{ __('account::lists.actions') }}</span></span></th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @foreach ($rows as $row)
                            <tr role="row" wire:key="row-{{ $row['id'] }}" dusk="admin-row-{{ $row['id'] }}">
                                <td role="cell" class="wc-table-main">
                                    <div class="flex min-w-0 items-center gap-3">
                                        @if ($bulkActions)
                                            <x-wirechat::checkbox value="{{ $row['id'] }}" wire:model.live="selected" aria-label="{{ __('account::lists.select', ['name' => $row['title']]) }}" />
                                        @endif
                                        @isset($row['avatar'])
                                            <x-wirechat::avatar :src="$row['avatar']['src']" :group="$row['avatar']['group']" class="size-9" />
                                        @else
                                            <x-wirechat::icon-box :icon="$row['icon'] ?? 'file'" class="size-9" />
                                        @endisset
                                        <div class="wc-table-about">
                                            <p class="max-w-full font-semibold" dir="auto">
                                                @if ($row['url'] ?? null)
                                                    <x-wirechat::link :href="$row['url']" class="block rounded underline-offset-2 outline-hidden hover:underline focus-visible:ring-2 focus-visible:ring-primary-500"><x-wirechat::line :value="$row['title']" /></x-wirechat::link>
                                                @else
                                                    <x-wirechat::line :value="$row['title']" />
                                                @endif
                                            </p>
                                            @if ($row['showSubtitle'])
                                                <p class="max-w-full text-zinc-500 dark:text-zinc-400" dir="auto"><x-wirechat::line :value="$row['subtitle']" /></p>
                                            @endif
                                            @if ($row['links'] ?? [])
                                                <div class="wc-table-links">
                                                    @foreach ($row['links'] as $ref)
                                                        @unless ($ref && $ref['label'] === $row['title'] && ($row['actions'] ?? []))
                                                            @include('app::admin.ref')
                                                        @endunless
                                                    @endforeach
                                                </div>
                                            @endif
                                            @if ($row['badges'] ?? [])
                                                <p class="flex max-w-full flex-wrap gap-1 @min-[44rem]:flex-nowrap">
                                                    @foreach ($row['badges'] as $badge)
                                                        <x-wirechat::badge :tone="$badge['tone']" :icon="$badge['icon']">{{ $badge['label'] }}</x-wirechat::badge>
                                                    @endforeach
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                @foreach ($shown as $column => $label)
                                    <td role="cell" wire:key="cell-{{ $column }}" data-label="{{ $label }}" @if (blank($row['cells'][$column] ?? null)) data-empty @endif>
                                        <x-wirechat::line :value="filled($row['cells'][$column] ?? null) ? $row['cells'][$column] : '—'" class="wc-table-value" dir="auto" />
                                    </td>
                                @endforeach
                                <td role="cell" class="wc-table-actions">
                                    <div class="flex items-center gap-1.5">
                                        @if ($peekKind)
                                            <x-wirechat::button variant="icon" icon="info" wire:click="$dispatch('admin-peek', { kind: '{{ $peekKind }}', record: '{{ $row['id'] }}' })"
                                                aria-label="{{ __('account::extras.peek') }}: {{ $row['title'] }}" title="{{ __('account::extras.peek') }}" class="size-9! pointer-coarse:size-11!"></x-wirechat::button>
                                        @endif
                                        @foreach ($row['actions'] ?? [] as $action)
                                            @if ($action['href'] ?? null)
                                                <x-wirechat::link :href="$action['href']" title="{{ $action['label'] }}" class="wc-table-action relative inline-flex min-w-0 items-center justify-center gap-1 rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:hover:bg-zinc-800">
                                                    <x-wirechat::glyph :name="$action['icon']" /><span class="wc-table-action-name truncate">{{ $action['label'] }}</span>
                                                </x-wirechat::link>
                                            @else
                                                <x-wirechat::button size="sm" :variant="($action['danger'] ?? false) ? 'danger' : 'default'" :icon="$action['icon']" wire:click="{{ $action['click'] }}" wire:loading.attr="disabled" :wire:confirm="$action['confirm'] ?? null" title="{{ $action['label'] }}" class="wc-table-action min-w-0" :data-wc-danger="($action['danger'] ?? false) ?: null"><span class="wc-table-action-name truncate">{{ $action['label'] }}</span></x-wirechat::button>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                            @isset($row['detail'])
                                <tr role="row" wire:key="detail-{{ $row['id'] }}" class="wc-table-detail">
                                    <td role="cell" colspan="{{ count($shown) + 2 }}">
                                        <div class="wc-table-pane">@include($row['detail'], ['row' => $row])</div>
                                    </td>
                                </tr>
                            @endisset
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-wirechat::empty-state :icon="$narrowed ? 'search' : ($recordGlyph ?? 'inbox')">{{ $narrowed ? __('account::admin.empty') : __('account::lists.nothing_yet') }}</x-wirechat::empty-state>
        @endif

        @include('app::admin.pager')
    </x-wirechat::card>

    @isset($after)
        @include($after)
    @endisset
</div>
