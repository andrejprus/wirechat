{{-- The head of one record: where to go back, its picture, its name and what can be done with it. --}}
@props(['title'])

<header {{ $attributes->class('flex min-w-0 flex-col gap-3') }}>
    @isset($back)
        <div>{{ $back }}</div>
    @endisset
    <div class="flex min-w-0 flex-wrap items-center gap-x-4 gap-y-3">
        {{ $picture ?? '' }}
        <div class="min-w-48 flex-1">
            <h2 class="text-lg font-semibold wrap-anywhere" dir="auto">{{ $title }}</h2>
            {{ $slot }}
        </div>
        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>
</header>
