<div class="flex flex-col gap-4 text-sm wrap-anywhere">
    @include('app::admin.loading')
    <header class="flex items-center gap-3">
        @if ($avatar)
            <x-wirechat::avatar :src="$avatar['src']" :group="$avatar['group']" class="size-12" />
        @else
            <x-wirechat::glyph :name="$icon" bare class="size-8" />
        @endif
        <h3 class="text-lg font-semibold" dir="auto">{{ $title }}</h3>
    </header>

    <dl class="grid gap-x-4 gap-y-2 sm:grid-cols-2">
        @foreach ($facts as $fact)
            @if ($fact['value'] !== null || $fact['refs'])
                <div wire:key="fact-{{ $loop->index }}">
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ $fact['label'] }}</dt>
                    <dd class="flex flex-col gap-1 font-medium whitespace-pre-line" dir="auto">
                        {{ $fact['value'] }}
                        @foreach ($fact['refs'] as $ref)
                            @include('app::admin.ref')
                        @endforeach
                    </dd>
                </div>
            @endif
        @endforeach
    </dl>

    @if ($download)
        <x-wirechat::link :href="$download['url']" class="inline-flex items-center gap-1 self-start underline"><x-wirechat::glyph name="download" />{{ $download['label'] }}</x-wirechat::link>
    @endif

    @foreach ($related as $section)
        @if ($section['refs'])
            <section wire:key="related-{{ $loop->index }}">
                <h4 class="font-semibold">{{ $section['heading'] }}</h4>
                <ul class="flex flex-col gap-1">
                    @foreach ($section['refs'] as $ref)
                        <li>@include('app::admin.ref')</li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endforeach
</div>
