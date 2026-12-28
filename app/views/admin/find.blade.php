<div class="flex flex-col gap-4 text-sm wrap-anywhere">
    @include('app::admin.loading')
    @include('app::admin.field', ['name' => 'q', 'label' => __('account::find.label'), 'long' => false, 'live' => true])

    @forelse ($sections as $title => $rows)
        <section wire:key="found-{{ $title }}">
            <h2 class="font-semibold">{{ __('account::find.'.$title) }}</h2>
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($rows as $row)
                    <li wire:key="found-{{ $title }}-{{ $loop->index }}">
                        <x-wirechat::link :href="$row['url']" class="flex items-center gap-3 py-2">
                            @if ($row['avatar'])
                                <x-wirechat::avatar :src="$row['avatar']['src']" class="size-9" />
                            @else
                                <x-wirechat::glyph name="document" />
                            @endif
                            <span class="min-w-0">
                                <span class="block font-medium" dir="auto">{{ $row['label'] }}</span>
                                <span class="block text-xs text-zinc-500 dark:text-zinc-400" dir="auto">{{ $row['detail'] }}</span>
                            </span>
                        </x-wirechat::link>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        @if ($searched)
            <p class="py-6 text-center text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</p>
        @endif
    @endforelse
</div>
