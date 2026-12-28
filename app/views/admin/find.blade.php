<div class="flex min-w-0 max-w-3xl flex-col gap-4 text-sm wrap-anywhere">
    @include('app::admin.loading', ['target' => 'q'])
    @include('app::admin.field', ['name' => 'q', 'label' => __('account::find.label'), 'long' => false, 'live' => true])

    @forelse ($sections as $title => $rows)
        <x-wirechat::card icon="search" :title="__('account::find.'.$title)" flush wire:key="found-{{ $title }}">
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($rows as $row)
                    <li wire:key="found-{{ $title }}-{{ $loop->index }}">
                        <x-wirechat::link :href="$row['url']" class="flex items-center gap-3 px-4 py-2.5 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-inset dark:hover:bg-zinc-800">
                            @if ($row['avatar'])
                                <x-wirechat::avatar :src="$row['avatar']['src']" class="size-9" />
                            @else
                                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-zinc-100 dark:bg-zinc-800"><x-wirechat::glyph name="file" /></span>
                            @endif
                            <span class="min-w-0">
                                <span class="block font-medium" dir="auto">{{ $row['label'] }}</span>
                                <span class="block text-xs text-zinc-500 dark:text-zinc-400" dir="auto">{{ $row['detail'] }}</span>
                            </span>
                        </x-wirechat::link>
                    </li>
                @endforeach
            </ul>
        </x-wirechat::card>
    @empty
        @if ($searched)
            <x-wirechat::card><x-wirechat::empty-state icon="search">{{ __('account::admin.empty') }}</x-wirechat::empty-state></x-wirechat::card>
        @endif
    @endforelse
</div>
