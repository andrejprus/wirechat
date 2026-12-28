@if ($ref)
    @if ($ref['url'])
        <x-wirechat::link :href="$ref['url']" class="inline-flex min-w-0 items-center gap-1.5 self-start rounded font-medium text-primary-700 underline-offset-2 outline-hidden hover:underline focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-300" dir="auto">
            @if ($ref['avatar'])
                <x-wirechat::avatar :src="$ref['avatar']['src']" :group="$ref['avatar']['group']" class="size-6" />
            @else
                <x-wirechat::glyph :name="$ref['icon']" />
            @endif
            {{ $ref['label'] }}
        </x-wirechat::link>
    @else
        <span class="inline-flex min-w-0 items-center gap-1.5" dir="auto"><x-wirechat::glyph :name="$ref['icon']" />{{ $ref['label'] }}</span>
    @endif
@endif
