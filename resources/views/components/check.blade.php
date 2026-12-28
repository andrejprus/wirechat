{{-- A checkbox and its label. The attributes go to the checkbox. --}}
{{-- The box is as high as a line of the text, so it stays level with the first one. --}}
<x-wirechat::label class="flex min-h-7 min-w-0 cursor-pointer items-start gap-2.5 py-1 text-sm">
    <x-wirechat::checkbox {{ $attributes }} />
    <span class="min-w-0 wrap-anywhere">{{ $slot }}</span>
</x-wirechat::label>
