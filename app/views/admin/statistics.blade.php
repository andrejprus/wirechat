<div class="flex flex-col gap-5 text-sm wrap-anywhere">
    @include('app::admin.loading')
    @if ($attention)
        <section aria-label="{{ __('account::statistics.needs_attention') }}" class="flex flex-wrap gap-2">
            @foreach ($attention as $item)
                <x-wirechat::link :href="$item['url']" wire:navigate class="flex items-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100">
                    <x-wirechat::glyph :name="$item['icon']" />{{ $item['label'] }}: <span class="font-semibold">{{ $item['count'] }}</span>
                </x-wirechat::link>
            @endforeach
        </section>
    @endif

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        @foreach ($tiles as $name => $tile)
            <div wire:key="tile-{{ $name }}" dusk="admin-statistic-{{ $name }}" class="grid">
                @if ($tile['url'])
                    <x-wirechat::link :href="$tile['url']" class="grid rounded-xl outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
                        <x-wirechat::stat-tile :label="$tile['label']" :value="$tile['value']" :icon="$tile['icon']" />
                    </x-wirechat::link>
                @else
                    <x-wirechat::stat-tile :label="$tile['label']" :value="$tile['value']" :icon="$tile['icon']" />
                @endif
            </div>
        @endforeach
    </div>
    <p class="flex flex-wrap items-center gap-2"><x-wirechat::glyph name="chat" />
        @foreach (['private' => 'private_chats', 'groups' => 'group_chats'] as $kind => $label)
            @if ($chatLinks[$kind])
                <x-wirechat::link :href="$chatLinks[$kind]" class="underline">{{ __('account::statistics.'.$label) }}: {{ $chats[$kind] }}</x-wirechat::link>
            @else
                <span>{{ __('account::statistics.'.$label) }}: {{ $chats[$kind] }}</span>
            @endif
        @endforeach
    </p>

    <section class="flex flex-col gap-3">
        <div class="flex flex-wrap items-end gap-2">
            @include('app::admin.field', ['name' => 'from', 'label' => __('account::moderation.filters.from'), 'long' => false, 'inputType' => 'date'])
            @include('app::admin.field', ['name' => 'to', 'label' => __('account::moderation.filters.to'), 'long' => false, 'inputType' => 'date'])
            @include('app::admin.field', ['name' => 'language', 'label' => __('account::statistics.language'), 'long' => false])
            @include('app::admin.field', ['name' => 'country', 'label' => __('account::statistics.country'), 'long' => false])
            <x-wirechat::button size="sm" icon="search" wire:click="$refresh">{{ __('account::statistics.show') }}</x-wirechat::button>
            <x-wirechat::button size="sm" icon="download" wire:click="export" wire:loading.attr="disabled">CSV</x-wirechat::button>
        </div>
        <table class="w-full">
            <thead>
                <tr class="text-zinc-500 dark:text-zinc-400">
                    <th class="py-1 text-start font-medium">{{ __('account::statistics.figure') }}</th>
                    <th class="text-end font-medium">{{ __('account::statistics.period') }}</th>
                    <th class="text-end font-medium">{{ __('account::statistics.previous') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($figures as $figure)
                    <tr>
                        <th class="py-1 text-start font-normal">
                            @if ($figure['url'])
                                <x-wirechat::link :href="$figure['url']" class="underline">{{ $figure['label'] }}</x-wirechat::link>
                            @else
                                {{ $figure['label'] }}
                            @endif
                        </th>
                        <td class="text-end font-semibold">{{ $figure['value'] }}</td>
                        <td class="text-end">{{ $figure['before'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    @foreach ($breakdowns as $title => $rows)
        <details wire:key="breakdown-{{ $title }}" class="rounded-lg border border-zinc-200 p-2 dark:border-zinc-700">
            <summary class="flex cursor-pointer items-center gap-2"><x-wirechat::glyph name="list" />{{ __('account::statistics.'.$title) }}</summary>
            <ul class="mt-2">
                @forelse ($rows as $row)
                    <li class="flex justify-between gap-3">
                        @if ($row['url'])
                            <x-wirechat::link :href="$row['url']" class="underline" dir="auto">{{ $row['name'] }}</x-wirechat::link>
                        @else
                            <span dir="auto">{{ $row['name'] }}</span>
                        @endif
                        <span>{{ $row['total'] }}</span>
                    </li>
                @empty
                    <li class="text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
                @endforelse
            </ul>
        </details>
    @endforeach

    @foreach ($charts as $title => $values)
        @include('app::admin.chart')
    @endforeach

    <details class="rounded-lg border border-zinc-200 p-2 dark:border-zinc-700">
        <summary class="flex cursor-pointer items-center gap-2"><x-wirechat::glyph name="calendar" />{{ __('account::statistics.by_day') }}</summary>
        <div class="mt-2 overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="text-zinc-500 dark:text-zinc-400">
                        <th class="text-start font-medium">{{ __('account::statistics.day') }}</th>
                        @foreach (['new_users', 'messages', 'reports', 'restrictions', 'appeals'] as $name)
                            <th class="px-1 text-end font-medium">{{ __('account::statistics.figures.'.$name) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($days as $day => $counts)
                        <tr wire:key="day-{{ $day }}">
                            <th class="text-start font-normal">{{ $day }}</th>
                            @foreach ($counts as $total)
                                <td class="px-1 text-end">{{ $total }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</div>
