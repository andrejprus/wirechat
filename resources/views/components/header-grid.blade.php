{{-- A dialog header: back at the start, the name in the middle, the action at the end. --}}
<div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 pb-2 [&>:first-child]:justify-self-start [&>:last-child]:justify-self-end">
    {{ $slot }}
</div>
