<div class="flex min-w-0 flex-col gap-4 text-sm">
    <x-wirechat::subject-header :title="$title">
        <x-slot:picture>
            @if ($avatar)
                <x-wirechat::avatar :src="$avatar['src']" :group="$avatar['group']" class="size-12" />
            @else
                <x-wirechat::icon-box :icon="$icon" class="size-12 text-xl" />
            @endif
        </x-slot:picture>
    </x-wirechat::subject-header>

    <x-wirechat::card>
        <x-wirechat::facts>
            @foreach ($facts as $fact)
                @if ($fact['value'] !== null || $fact['refs'])
                    <x-wirechat::fact :label="$fact['label']" :icon="$fact['icon'] ?? 'info'" wire:key="fact-{{ $loop->index }}" :value="$fact['value']">@foreach ($fact['refs'] as $ref)<span class="flex">@include('app::admin.ref')</span>@endforeach</x-wirechat::fact>
                @endif
            @endforeach
        </x-wirechat::facts>
        @if ($download)
            <x-wirechat::link :href="$download['url']" class="inline-flex items-center gap-1.5 self-start rounded-lg border border-zinc-200 px-3 py-2 font-medium outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:hover:bg-zinc-800"><x-wirechat::glyph name="download" />{{ $download['label'] }}</x-wirechat::link>
        @endif
    </x-wirechat::card>

    @foreach ($related as $section)
        @if ($section['refs'])
            <x-wirechat::card :icon="$section['icon'] ?? 'link'" :title="$section['heading']" wire:key="related-{{ $loop->index }}">
                <ul class="flex flex-col gap-2">
                    @foreach ($section['refs'] as $ref)
                        <li class="min-w-0">@include('app::admin.ref')</li>
                    @endforeach
                </ul>
            </x-wirechat::card>
        @endif
    @endforeach
</div>
