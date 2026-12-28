<div class="flex min-w-0 flex-col gap-4">
    @isset($before)
        @include($before)
    @endisset

    <div class="flex min-w-0 flex-col gap-3">
        <div class="flex flex-wrap items-end gap-2">
            <div class="min-w-56 flex-1">
                @include('app::admin.search', ['label' => $searchLabel])
            </div>
            <x-wirechat::field :label="__('account::usercard.sort')" class="flex-row items-center [&>span]:whitespace-nowrap">
                <x-wirechat::select wire:model.live="sort" class="wc-select">
                    @foreach ($sorts as $value => $option)
                        <option value="{{ $value }}">{{ $option }}</option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::field>
            <x-wirechat::field :label="__('account::usercard.per_page')" class="flex-row items-center [&>span]:whitespace-nowrap">
                <x-wirechat::select wire:model.live.number="perPage" class="wc-select">
                    @foreach ($sizes as $value)
                        <option value="{{ $value }}">{{ $value }}</option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::field>
            <x-wirechat::button size="sm" icon="download" wire:click="export" wire:loading.attr="disabled" class="min-h-10">{{ __('account::moderation.filters.export') }}</x-wirechat::button>
        </div>

        @if ($fields)
            <x-wirechat::disclosure :title="__('account::lists.filters')" icon="sliders" :count="$applied" :open="$applied > 0" wire:key="list-filters">
                <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,11rem),1fr))] gap-3">
                    @foreach ($fields as $name => $field)
                        <x-wirechat::field :label="$field['label']" wire:key="filter-{{ $name }}">
                            @if ($field['type'] === 'select')
                                <x-wirechat::select wire:model.live="filters.{{ $name }}" class="wc-select">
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
                <fieldset class="flex flex-wrap gap-x-4 gap-y-2">
                    <legend class="mb-2 text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::lists.hide_columns') }}</legend>
                    @foreach ($columns as $column => $label)
                        <x-wirechat::check value="{{ $column }}" wire:model.live="hidden">{{ $label }}</x-wirechat::check>
                    @endforeach
                </fieldset>
            @endif
            @if ($views)
                <ul class="flex flex-wrap gap-2">
                    @foreach ($views as $id => $name)
                        <li wire:key="view-{{ $id }}" class="flex items-center gap-1">
                            <x-wirechat::button size="sm" icon="list" wire:click="applyView({{ $id }})" dir="auto">{{ $name }}</x-wirechat::button>
                            <x-wirechat::button variant="icon" icon="trash" wire:click="deleteView({{ $id }})" aria-label="{{ __('account::lists.delete_view', ['name' => $name]) }}"></x-wirechat::button>
                        </li>
                    @endforeach
                </ul>
            @endif
            <form wire:submit="saveView" class="flex flex-wrap items-end gap-2">
                <div class="w-full max-w-xs">
                    @include('app::admin.field', ['name' => 'viewName', 'label' => __('account::lists.view_name'), 'long' => false])
                </div>
                <x-wirechat::button type="submit" size="sm" icon="check" wire:loading.attr="disabled" class="min-h-10">{{ __('account::lists.save_view') }}</x-wirechat::button>
            </form>
        </x-wirechat::disclosure>
    </div>

    <x-wirechat::card flush class="overflow-clip">
        @if ($rows || $narrowed)
            <div class="flex min-h-14 flex-wrap items-center gap-2 border-b border-zinc-200 px-3 py-2 text-sm dark:border-zinc-800">
                @if ($rows)
                    <x-wirechat::button size="sm" variant="subtle" icon="select" wire:click="selectPage">{{ __('account::lists.select_page') }}</x-wirechat::button>
                @endif
                @if ($this->selected)
                    <span role="status" class="font-semibold">{{ __('account::lists.selected', ['count' => count($this->selected)]) }}</span>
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

        <div wire:loading.delay wire:target="search, sort, perPage, filters, hidden, applyView, clearFilters, previousPage, nextPage, open, show, manage, startRemoval, edit, editTemplate" class="w-full">
            <x-wirechat::skeleton shape="table" :count="6" />
        </div>

        @if ($rows)
            <div class="wc-table-wrap" wire:loading.delay.remove wire:target="search, sort, perPage, filters, hidden, applyView, clearFilters, previousPage, nextPage, open, show, manage, startRemoval, edit, editTemplate">
                <table class="wc-table" role="table">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th role="columnheader" scope="col" class="wc-table-main">{{ __('account::lists.record') }}</th>
                            @foreach ($shown as $column => $label)
                                <th role="columnheader" scope="col" wire:key="head-{{ $column }}">{{ $label }}</th>
                            @endforeach
                            <th role="columnheader" scope="col" class="wc-table-actions"><span class="sr-only">{{ __('account::lists.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @foreach ($rows as $row)
                            <tr role="row" wire:key="row-{{ $row['id'] }}" dusk="admin-row-{{ $row['id'] }}">
                                <td role="cell" class="wc-table-main">
                                    <div class="flex items-start gap-3">
                                        <x-wirechat::input type="checkbox" value="{{ $row['id'] }}" wire:model.live="selected" aria-label="{{ __('account::lists.select', ['name' => $row['title']]) }}"
                                            class="wc-checkbox mt-2.5 size-4 rounded" />
                                        @isset($row['avatar'])
                                            <x-wirechat::avatar :src="$row['avatar']['src']" :group="$row['avatar']['group']" class="size-9" />
                                        @else
                                            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                                <x-wirechat::glyph :name="$row['icon'] ?? 'file'" />
                                            </span>
                                        @endisset
                                        <div class="flex min-w-0 flex-1 flex-col items-start gap-1 wrap-anywhere">
                                            <p class="font-semibold" dir="auto">
                                                @if ($row['url'] ?? null)
                                                    <x-wirechat::link :href="$row['url']" class="rounded underline-offset-2 outline-hidden hover:underline focus-visible:ring-2 focus-visible:ring-primary-500">{{ $row['title'] }}</x-wirechat::link>
                                                @else
                                                    {{ $row['title'] }}
                                                @endif
                                            </p>
                                            @if (($row['subtitle'] ?? null) && ! in_array($row['subtitle'], array_intersect_key($row['cells'] ?? [], $shown), true))
                                                <p class="text-zinc-500 dark:text-zinc-400" dir="auto">{{ $row['subtitle'] }}</p>
                                            @endif
                                            @if ($row['links'] ?? [])
                                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                                                    @foreach ($row['links'] as $ref)
                                                        @unless ($ref && $ref['label'] === $row['title'] && ($row['actions'] ?? []))
                                                            @include('app::admin.ref')
                                                        @endunless
                                                    @endforeach
                                                </div>
                                            @endif
                                            @if ($row['badges'] ?? [])
                                                <p class="flex flex-wrap gap-1">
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
                                        <span class="wc-table-value" dir="auto">{{ filled($row['cells'][$column] ?? null) ? $row['cells'][$column] : '—' }}</span>
                                    </td>
                                @endforeach
                                <td role="cell" class="wc-table-actions">
                                    <div class="flex items-center gap-1.5">
                                        @if ($peekKind)
                                            <x-wirechat::button variant="icon" icon="info" wire:click="$dispatch('admin-peek', { kind: '{{ $peekKind }}', record: '{{ $row['id'] }}' })"
                                                aria-label="{{ __('account::extras.peek') }}: {{ $row['title'] }}" title="{{ __('account::extras.peek') }}"></x-wirechat::button>
                                        @endif
                                        @foreach ($row['actions'] ?? [] as $action)
                                            @if ($action['href'] ?? null)
                                                <x-wirechat::link :href="$action['href']" class="inline-flex items-center gap-1 rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:hover:bg-zinc-800">
                                                    <x-wirechat::glyph :name="$action['icon']" />{{ $action['label'] }}
                                                </x-wirechat::link>
                                            @else
                                                <x-wirechat::button size="sm" :variant="($action['danger'] ?? false) ? 'danger' : 'default'" :icon="$action['icon']" wire:click="{{ $action['click'] }}" wire:loading.attr="disabled" :wire:confirm="$action['confirm'] ?? null" :data-wc-danger="($action['danger'] ?? false) ?: null">{{ $action['label'] }}</x-wirechat::button>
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
            <x-wirechat::empty-state :icon="$narrowed ? 'search' : 'inbox'">{{ $narrowed ? __('account::admin.empty') : __('account::lists.nothing_yet') }}</x-wirechat::empty-state>
        @endif

        @include('app::admin.pager')
    </x-wirechat::card>

    @isset($after)
        @include($after)
    @endisset
</div>
