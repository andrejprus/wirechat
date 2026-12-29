@props(['title'])

<header {{ $attributes->class('wc-gutter flex min-w-0 flex-wrap items-center gap-x-4 gap-y-3 @2xl:flex-nowrap') }}>
    @isset($back)
        <div class="basis-full @2xl:basis-auto">{{ $back }}</div>
    @endisset
    {{ $picture ?? '' }}
    <div class="flex min-w-48 flex-1 flex-col @2xl:min-w-0 @2xl:flex-row @2xl:items-center @2xl:gap-x-4">
        <h2 class="min-w-0 text-lg font-semibold" dir="auto"><x-wirechat::line :value="$title" /></h2>
        {{ $slot }}
    </div>
    @isset($actions)
        <div class="wc-bar">{{ $actions }}</div>
    @endisset
</header>
