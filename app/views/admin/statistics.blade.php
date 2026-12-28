<div class="flex min-w-0 flex-col gap-4 text-sm wrap-anywhere">
    @include('app::admin.loading', ['target' => '$refresh'])
    @if ($attention)
        <section aria-label="{{ __('account::statistics.needs_attention') }}" class="rounded-xl border border-amber-300 bg-amber-50 p-3 dark:border-amber-900 dark:bg-amber-950">
            <h2 class="mb-2 flex items-center gap-2 font-semibold text-amber-900 dark:text-amber-100"><x-wirechat::glyph name="warning" />{{ __('account::statistics.needs_attention') }}</h2>
            <ul class="flex flex-wrap gap-2">
                @foreach ($attention as $item)
                    <li>
                        <x-wirechat::link :href="$item['url']" wire:navigate class="flex min-h-10 items-center gap-2 rounded-lg border border-amber-300 bg-white px-3 py-1.5 font-medium text-zinc-900 outline-hidden hover:bg-amber-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-amber-800 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:bg-zinc-800">
                            <x-wirechat::glyph :name="$item['icon']" />{{ $item['label'] }}: <span class="font-semibold tabular-nums">{{ $item['count'] }}</span>
                        </x-wirechat::link>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <x-wirechat::card flush>
        <div class="grid grid-cols-2 gap-px overflow-hidden rounded-xl bg-zinc-200 @2xl:grid-cols-3 @5xl:grid-cols-6 dark:bg-zinc-800">
            @foreach ($tiles as $name => $tile)
                <div wire:key="tile-{{ $name }}" dusk="admin-statistic-{{ $name }}" class="grid min-w-0 bg-white dark:bg-zinc-900">
                    @if ($tile['url'])
                        <x-wirechat::link :href="$tile['url']" class="flex min-w-0 flex-col gap-1 p-4 outline-hidden hover:bg-zinc-50 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-inset dark:hover:bg-zinc-800">
                            <span class="flex items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400"><x-wirechat::glyph :name="$tile['icon']" />{{ $tile['label'] }}</span>
                            <span class="text-2xl font-semibold tabular-nums">{{ $tile['value'] }}</span>
                        </x-wirechat::link>
                    @else
                        <div class="flex min-w-0 flex-col gap-1 p-4">
                            <span class="flex items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400"><x-wirechat::glyph :name="$tile['icon']" />{{ $tile['label'] }}</span>
                            <span class="text-2xl font-semibold tabular-nums">{{ $tile['value'] }}</span>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </x-wirechat::card>

    <p class="flex flex-wrap items-center gap-x-4 gap-y-1"><x-wirechat::glyph name="chat" />
        @foreach (['private' => 'private_chats', 'groups' => 'group_chats'] as $kind => $label)
            @if ($chatLinks[$kind])
                <x-wirechat::link :href="$chatLinks[$kind]" class="underline">{{ __('account::statistics.'.$label) }}: {{ $chats[$kind] }}</x-wirechat::link>
            @else
                <span>{{ __('account::statistics.'.$label) }}: {{ $chats[$kind] }}</span>
            @endif
        @endforeach
    </p>

    <x-wirechat::card flush>
        <div class="grid items-end gap-3 p-4 @lg:grid-cols-2 @4xl:grid-cols-[repeat(4,minmax(0,1fr))_auto]">
            @include('app::admin.field', ['name' => 'from', 'label' => __('account::moderation.filters.from'), 'long' => false, 'inputType' => 'date'])
            @include('app::admin.field', ['name' => 'to', 'label' => __('account::moderation.filters.to'), 'long' => false, 'inputType' => 'date'])
            @include('app::admin.field', ['name' => 'language', 'label' => __('account::statistics.language'), 'long' => false])
            @include('app::admin.field', ['name' => 'country', 'label' => __('account::statistics.country'), 'long' => false])
            <div class="flex gap-2">
                <x-wirechat::button size="sm" variant="primary" icon="search" class="min-h-10" wire:click="$refresh">{{ __('account::statistics.show') }}</x-wirechat::button>
                <x-wirechat::button size="sm" icon="download" class="min-h-10" wire:click="export" wire:loading.attr="disabled">CSV</x-wirechat::button>
            </div>
        </div>
        <div class="overflow-x-auto border-t border-zinc-200 dark:border-zinc-800">
            <table class="w-full">
                <thead>
                    <tr class="text-xs text-zinc-500 dark:text-zinc-400">
                        <th scope="col" class="px-4 py-2 text-start font-medium">{{ __('account::statistics.figure') }}</th>
                        <th scope="col" class="px-4 py-2 text-end font-medium">{{ __('account::statistics.period') }}</th>
                        <th scope="col" class="px-4 py-2 text-end font-medium">{{ __('account::statistics.previous') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($figures as $figure)
                        <tr class="border-t border-zinc-200 dark:border-zinc-800">
                            <th scope="row" class="px-4 py-2 text-start font-normal">
                                @if ($figure['url'])
                                    <x-wirechat::link :href="$figure['url']" class="underline">{{ $figure['label'] }}</x-wirechat::link>
                                @else
                                    {{ $figure['label'] }}
                                @endif
                            </th>
                            <td class="px-4 py-2 text-end text-base font-semibold whitespace-nowrap tabular-nums">{{ $figure['value'] }}</td>
                            <td class="px-4 py-2 text-end whitespace-nowrap text-zinc-500 tabular-nums dark:text-zinc-400">{{ $figure['before'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-wirechat::card>

    <div class="grid min-w-0 items-start gap-4 @4xl:grid-cols-2">
        @foreach ($charts as $chart)
            @include('app::admin.chart', $chart)
        @endforeach
    </div>

    <div class="grid min-w-0 items-start gap-4 @4xl:grid-cols-3">
        @foreach ($breakdowns as $title => $rows)
            <x-wirechat::card :title="__('account::statistics.'.$title)" icon="list" wire:key="breakdown-{{ $title }}">
                <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($rows as $row)
                        <li class="flex justify-between gap-3 py-1.5">
                            @if ($row['url'])
                                <x-wirechat::link :href="$row['url']" class="min-w-0 underline" dir="auto">{{ $row['name'] }}</x-wirechat::link>
                            @else
                                <span class="min-w-0" dir="auto">{{ $row['name'] }}</span>
                            @endif
                            <span class="font-medium tabular-nums">{{ $row['total'] }}</span>
                        </li>
                    @empty
                        <li class="py-1.5 text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
                    @endforelse
                </ul>
            </x-wirechat::card>
        @endforeach
    </div>

    <x-wirechat::disclosure :title="__('account::statistics.by_day')" icon="calendar" wire:key="by-day">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="text-xs text-zinc-500 dark:text-zinc-400">
                        <th scope="col" class="py-2 pe-3 text-start font-medium">{{ __('account::statistics.day') }}</th>
                        @foreach (['new_users', 'messages', 'reports', 'restrictions', 'appeals'] as $name)
                            <th scope="col" class="px-2 py-2 text-end font-medium">{{ __('account::statistics.figures.'.$name) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($days as $day => $counts)
                        <tr wire:key="day-{{ $day }}" class="border-t border-zinc-200 dark:border-zinc-800">
                            <th scope="row" class="py-1.5 pe-3 text-start font-normal whitespace-nowrap">{{ $day }}</th>
                            @foreach ($counts as $total)
                                <td class="px-2 py-1.5 text-end tabular-nums">{{ $total }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-wirechat::disclosure>
</div>
