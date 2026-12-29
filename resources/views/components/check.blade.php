@props(['icon' => null])

<x-wirechat::label class="flex min-h-7 min-w-0 cursor-pointer items-start gap-2.5 py-1 text-sm">
    <x-wirechat::checkbox {{ $attributes }} />
    <span class="min-w-0 wrap-anywhere">@if ($icon)<x-wirechat::glyph :name="$icon" />@endif{{ $slot }}</span>
</x-wirechat::label>
