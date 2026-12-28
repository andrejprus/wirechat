<div class="flex flex-col gap-3">
    @isset($before)
        @include($before)
    @endisset

    @include('app::admin.search', ['label' => $searchLabel])

    <div class="flex flex-wrap items-end gap-2 text-sm">
        @foreach ($fields as $name => $field)
            <x-wirechat::label wire:key="filter-{{ $name }}" class="flex flex-col gap-1 text-zinc-500 dark:text-zinc-400">
                {{ $field['label'] }}
                @if ($field['type'] === 'select')
                    <x-wirechat::select wire:model.live="filters.{{ $name }}" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                        <option value="">{{ __('account::moderation.filters.all') }}</option>
                        @foreach ($field['options'] as $value => $option)
                            <option value="{{ $value }}">{{ $option }}</option>
                        @endforeach
                    </x-wirechat::select>
                @else
                    <x-wirechat::input type="{{ $field['type'] }}" wire:model.live.debounce="filters.{{ $name }}" min="0" maxlength="100"
                        class="w-36 rounded-lg border border-zinc-200 bg-white px-2 py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                @endif
            </x-wirechat::label>
        @endforeach
        <x-wirechat::label class="flex flex-col gap-1 text-zinc-500 dark:text-zinc-400">
            {{ __('account::usercard.sort') }}
            <x-wirechat::select wire:model.live="sort" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                @foreach ($sorts as $value => $option)
                    <option value="{{ $value }}">{{ $option }}</option>
                @endforeach
            </x-wirechat::select>
        </x-wirechat::label>
        <x-wirechat::label class="flex flex-col gap-1 text-zinc-500 dark:text-zinc-400">
            {{ __('account::usercard.per_page') }}
            <x-wirechat::select wire:model.live.number="perPage" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                @foreach ($sizes as $value)
                    <option value="{{ $value }}">{{ $value }}</option>
                @endforeach
            </x-wirechat::select>
        </x-wirechat::label>
        @if ($narrowed)
            <x-wirechat::button size="sm" icon="x" wire:click="clearFilters">{{ __('account::lists.clear') }}</x-wirechat::button>
        @endif
        <x-wirechat::button size="sm" icon="download" wire:click="export" wire:loading.attr="disabled" class="ms-auto">{{ __('account::moderation.filters.export') }}</x-wirechat::button>
    </div>

    <details class="rounded-lg border border-zinc-200 p-2 text-sm dark:border-zinc-700" wire:key="list-views">
        <summary class="flex cursor-pointer items-center gap-2"><x-wirechat::glyph name="list" />{{ __('account::lists.views') }}</summary>
        <div class="mt-2 flex flex-col gap-3">
            @if ($columns)
                <fieldset class="flex flex-wrap gap-3">
                    <legend class="mb-1 text-zinc-500 dark:text-zinc-400">{{ __('account::lists.hide_columns') }}</legend>
                    @foreach ($columns as $column => $label)
                        <x-wirechat::label class="flex items-center gap-1.5">
                            <x-wirechat::input type="checkbox" value="{{ $column }}" wire:model.live="hidden" class="rounded border-zinc-300 dark:border-zinc-600" />
                            {{ $label }}
                        </x-wirechat::label>
                    @endforeach
                </fieldset>
            @endif
            @foreach ($views as $id => $name)
                <div wire:key="view-{{ $id }}" class="flex items-center gap-2">
                    <x-wirechat::button size="sm" icon="list" wire:click="applyView({{ $id }})" dir="auto">{{ $name }}</x-wirechat::button>
                    <x-wirechat::button variant="icon" icon="trash" wire:click="deleteView({{ $id }})" aria-label="{{ __('account::lists.delete_view', ['name' => $name]) }}"></x-wirechat::button>
                </div>
            @endforeach
            <form wire:submit="saveView" class="flex flex-wrap items-end gap-2">
                @include('app::admin.field', ['name' => 'viewName', 'label' => __('account::lists.view_name'), 'long' => false])
                <x-wirechat::button type="submit" size="sm" icon="check" wire:loading.attr="disabled">{{ __('account::lists.save_view') }}</x-wirechat::button>
            </form>
        </div>
    </details>

    <p wire:loading.delay role="status" class="flex items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
        <x-wirechat::glyph name="clock" />{{ __('account::lists.loading') }}
    </p>

    @if ($rows)
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <x-wirechat::button size="sm" icon="select" wire:click="selectPage">{{ __('account::lists.select_page') }}</x-wirechat::button>
            @if ($this->selected)
                <span role="status">{{ __('account::lists.selected', ['count' => count($this->selected)]) }}</span>
                <x-wirechat::button size="sm" icon="x" wire:click="clearSelection">{{ __('account::lists.clear') }}</x-wirechat::button>
                @foreach ($bulkActions as $action => $bulk)
                    <x-wirechat::button wire:key="bulk-{{ $action }}" size="sm" :icon="$bulk['icon']" wire:click="bulk('{{ $action }}')" wire:loading.attr="disabled"
                        wire:confirm="{{ __('account::lists.confirm_bulk', ['action' => $bulk['label']]) }}" @class(['!text-red-700 dark:!text-red-400' => $bulk['danger'] ?? false])>{{ $bulk['label'] }}</x-wirechat::button>
                @endforeach
            @endif
        </div>
    @endif

    <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($rows as $row)
            <li wire:key="row-{{ $row['id'] }}" dusk="admin-row-{{ $row['id'] }}" class="flex flex-wrap items-start gap-3 py-3">
                <x-wirechat::input type="checkbox" value="{{ $row['id'] }}" wire:model.live="selected" aria-label="{{ __('account::lists.select', ['name' => $row['title']]) }}"
                    class="mt-3 rounded border-zinc-300 dark:border-zinc-600" />
                @isset($row['avatar'])
                    <x-wirechat::avatar :src="$row['avatar']['src']" :group="$row['avatar']['group']" class="size-10" />
                @else
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                        <x-wirechat::glyph :name="$row['icon'] ?? 'file'" />
                    </span>
                @endisset
                <div class="min-w-0 flex-1 text-sm wrap-anywhere">
                    <p class="text-base font-medium" dir="auto">
                        @if ($row['url'] ?? null)
                            <x-wirechat::link :href="$row['url']" class="underline-offset-2 hover:underline">{{ $row['title'] }}</x-wirechat::link>
                        @else
                            {{ $row['title'] }}
                        @endif
                    </p>
                    @if ($row['subtitle'] ?? null)
                        <p class="text-zinc-500 dark:text-zinc-400" dir="auto">{{ $row['subtitle'] }}</p>
                    @endif
                    @if ($row['links'] ?? [])
                        <p class="flex flex-wrap items-center gap-x-4 gap-y-1">
                            @foreach ($row['links'] as $ref)
                                @include('app::admin.ref')
                            @endforeach
                        </p>
                    @endif
                    @if ($row['badges'] ?? [])
                        <p class="flex flex-wrap gap-2 text-xs font-medium">
                            @foreach ($row['badges'] as $badge)
                                <span @class([
                                    'inline-flex items-center gap-1',
                                    'text-red-600 dark:text-red-400' => $badge['tone'] === 'danger',
                                    'text-amber-700 dark:text-amber-400' => $badge['tone'] === 'warning',
                                    'text-primary-600 dark:text-primary-400' => $badge['tone'] === 'accent',
                                    'text-zinc-500 dark:text-zinc-400' => $badge['tone'] === 'muted',
                                ])><x-wirechat::glyph :name="$badge['icon']" />{{ $badge['label'] }}</span>
                            @endforeach
                        </p>
                    @endif
                    <dl class="flex flex-wrap gap-x-4 text-xs text-zinc-500 dark:text-zinc-400">
                        @foreach ($shown as $column => $label)
                            @if (filled($row['cells'][$column] ?? null))
                                <div class="flex gap-1"><dt>{{ $label }}:</dt><dd dir="auto" class="whitespace-pre-line text-zinc-700 dark:text-zinc-300">{{ $row['cells'][$column] }}</dd></div>
                            @endif
                        @endforeach
                    </dl>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($peekKind)
                        <x-wirechat::button variant="icon" icon="info" wire:click="$dispatch('admin-peek', { kind: '{{ $peekKind }}', record: '{{ $row['id'] }}' })"
                            aria-label="{{ __('account::extras.peek') }}: {{ $row['title'] }}" title="{{ __('account::extras.peek') }}"></x-wirechat::button>
                    @endif
                    @foreach ($row['actions'] ?? [] as $action)
                        @if ($action['href'] ?? null)
                            <x-wirechat::link :href="$action['href']" class="inline-flex items-center gap-1 rounded-lg px-3 py-2 text-sm underline">
                                <x-wirechat::glyph :name="$action['icon']" />{{ $action['label'] }}
                            </x-wirechat::link>
                        @else
                            <x-wirechat::button size="sm" :icon="$action['icon']" wire:click="{{ $action['click'] }}" wire:loading.attr="disabled" :wire:confirm="$action['confirm'] ?? null"
                                @class(['!text-red-700 dark:!text-red-400' => $action['danger'] ?? false])>{{ $action['label'] }}</x-wirechat::button>
                        @endif
                    @endforeach
                </div>
                @isset($row['detail'])
                    <div class="w-full">@include($row['detail'], ['row' => $row])</div>
                @endisset
            </li>
        @empty
            <li class="flex flex-col items-center gap-2 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                <x-wirechat::glyph :name="$narrowed ? 'search' : 'inbox'" bare class="size-8" />
                {{ $narrowed ? __('account::admin.empty') : __('account::lists.nothing_yet') }}
            </li>
        @endforelse
    </ul>

    @include('app::admin.pager')

    @isset($after)
        @include($after)
    @endisset
</div>
