<div class="flex min-w-0 flex-col gap-4 text-sm">
    @include('app::admin.loading', ['target' => 'q'])
    <div class="wc-gutter">@include('app::admin.field', ['name' => 'q', 'label' => __('account::find.label'), 'long' => false, 'live' => true])</div>

    @forelse ($sections as $title => $rows)
        <x-wirechat::card :icon="$sectionGlyphs[$title] ?? 'search'" :title="__('account::find.'.$title)" flush wire:key="found-{{ $title }}">
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($rows as $row)
                    <li wire:key="found-{{ $title }}-{{ $loop->index }}">
                        <x-wirechat::link :href="$row['url']" class="flex items-center gap-3 px-4 py-1.5 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-inset dark:hover:bg-zinc-800">
                            @if ($row['avatar'])
                                <x-wirechat::avatar :src="$row['avatar']['src']" class="size-9" />
                            @else
                                <x-wirechat::icon-box :icon="$sectionGlyphs[$title] ?? 'file'" class="size-9" />
                            @endif
                            <x-wirechat::line :value="$row['label']" class="font-medium" dir="auto" />
                            <x-wirechat::line :value="$row['detail']" class="text-xs text-zinc-500 dark:text-zinc-400" dir="auto" />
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
