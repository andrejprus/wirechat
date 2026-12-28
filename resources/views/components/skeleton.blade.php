{{--
    Grey shapes in place of content that is still on its way. Shapes: line, rows,
    chat, panel, info, settings, grid,
    table and page. Set announce to false inside a region
    that already says that it is loading.
--}}
@props(['shape' => 'rows', 'count' => 3, 'announce' => true])

<div data-wc-skeleton="{{ $shape }}" {{ $attributes->class('w-full min-w-0') }} @if ($announce) role="status" @endif>
    @if ($announce)
        <span class="sr-only">{{ __('wirechat::chat.accessibility.loading') }}</span>
    @endif

    <div aria-hidden="true" @class(['w-full motion-safe:animate-pulse', 'flex h-full flex-col' => $shape === 'chat'])>
        @switch($shape)
            @case('line')
                @for ($i = 0; $i < $count; $i++)
                    <div class="mx-auto my-1 h-3 w-32 rounded-full bg-zinc-200 dark:bg-zinc-700"></div>
                @endfor
                @break

            @case('grid')
                <div class="grid grid-cols-[repeat(auto-fill,minmax(6rem,1fr))] gap-0.5">
                    @for ($i = 0; $i < $count; $i++)
                        <div class="aspect-square bg-zinc-200 dark:bg-zinc-800"></div>
                    @endfor
                </div>
                @break

            @case('table')
                <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @for ($i = 0; $i < $count; $i++)
                        <div class="flex items-center gap-4 px-4 py-3">
                            <div class="size-9 shrink-0 rounded-lg bg-zinc-200 dark:bg-zinc-800"></div>
                            <div class="h-4 flex-[2] rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                            <div class="h-4 flex-1 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                            <div class="hidden h-4 flex-1 rounded-full bg-zinc-200 sm:block dark:bg-zinc-800"></div>
                        </div>
                    @endfor
                </div>
                @break

            @case('page')
                <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
                    <div class="h-8 w-48 rounded-lg bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="h-10 rounded-lg bg-zinc-200 dark:bg-zinc-800"></div>
                    @for ($i = 0; $i < $count; $i++)
                        <div class="h-16 rounded-xl bg-zinc-200 dark:bg-zinc-800"></div>
                    @endfor
                </div>
                @break

            @case('settings')
                <div class="flex h-16 items-center gap-3 border-b border-zinc-200 px-4 dark:border-zinc-700">
                    <div class="size-6 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="h-4 w-36 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                </div>
                <div class="flex flex-col gap-4 p-4">
                    @for ($i = 0; $i < $count; $i++)
                        <div class="h-3 w-24 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                        <div class="h-24 rounded-2xl bg-zinc-200 dark:bg-zinc-800"></div>
                    @endfor
                </div>
                @break

            @case('chat')
                <div class="flex h-16 shrink-0 items-center gap-3 border-b border-zinc-200 px-4 dark:border-zinc-700">
                    <div class="size-10 shrink-0 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="h-4 w-40 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                </div>
                <div class="flex min-h-0 flex-1 flex-col justify-end gap-3 overflow-hidden p-4">
                    @for ($i = 0; $i < $count; $i++)
                        <div @class([
                            'shrink-0 rounded-2xl bg-zinc-200 dark:bg-zinc-800',
                            'h-12 w-3/5 max-w-sm' => $i % 3 === 0,
                            'h-16 w-1/2 max-w-xs self-end' => $i % 3 === 1,
                            'h-10 w-2/5 max-w-2xs' => $i % 3 === 2,
                        ])></div>
                    @endfor
                </div>
                <div class="flex h-16 shrink-0 items-center gap-3 border-t border-zinc-200 px-4 dark:border-zinc-700">
                    <div class="size-9 shrink-0 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="h-9 flex-1 rounded-xl bg-zinc-200 dark:bg-zinc-800"></div>
                    <div class="size-9 shrink-0 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                </div>
                @break

            @default
                @if ($shape === 'panel' || $shape === 'info')
                    <div class="flex h-16 items-center gap-3 border-b border-zinc-200 px-4 dark:border-zinc-700">
                        <div class="size-6 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                        <div class="h-4 w-36 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                    </div>
                @endif
                @if ($shape === 'info')
                    <div class="flex flex-col items-center gap-3 py-6">
                        <div class="size-24 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                        <div class="h-5 w-40 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                        <div class="h-3 w-24 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                    </div>
                @endif
                @for ($i = 0; $i < $count; $i++)
                    <div class="flex items-center gap-3 px-4 py-2.5">
                        <div class="size-10 shrink-0 rounded-full bg-zinc-200 dark:bg-zinc-800"></div>
                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <div @class(['h-3.5 rounded-full bg-zinc-200 dark:bg-zinc-800', 'w-1/2' => $i % 2 === 0, 'w-2/5' => $i % 2 === 1])></div>
                            <div @class(['h-3 rounded-full bg-zinc-200 dark:bg-zinc-800', 'w-3/4' => $i % 2 === 0, 'w-3/5' => $i % 2 === 1])></div>
                        </div>
                    </div>
                @endfor
        @endswitch
    </div>
</div>
