{{-- A checkbox and its label. The attributes go to the checkbox. --}}
<x-wirechat::label class="flex min-h-7 min-w-0 items-start gap-2.5 text-sm">
    <x-wirechat::input type="checkbox" {{ $attributes->class('wc-checkbox mt-0.5 size-4 rounded') }} />
    <span class="min-w-0 wrap-anywhere">{{ $slot }}</span>
</x-wirechat::label>
