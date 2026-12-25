@props(['align' => 'right', 'width' => '48', 'contentClasses' => ''])

@php
switch ($align) {
    case 'left':
        $alignmentClasses = 'ltr:origin-top-left rtl:origin-top-right start-0';
        break;
    case 'top':
        $alignmentClasses = 'origin-top';
        break;
    case 'right':
    default:
        $alignmentClasses = 'ltr:origin-top-right rtl:origin-top-left end-0';
        break;
}

switch ($width) {
    case '48':
        $width = 'w-48';
        break;
}
@endphp

<div x-ref="button" class="relative" x-data="{ open: false, focusTrigger() { this.$refs.trigger?.querySelector('button, a[href], [tabindex]')?.focus({ preventScroll: true }) } }" @keydown.escape="if (open) { open = false; focusTrigger(); $event.stopPropagation() }" @click.outside="open = false" @close.stop="open = false">
    <div x-ref="trigger" {{ $trigger->attributes->class('flex items-center justify-center') }} @click="open = ! open">
        {{ $trigger }}
    </div>

    <div x-show="open"
            x-anchor="$refs.button"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"

            {{-- class="absolute z-50 mt-2 shadow-lg {{ $alignmentClasses }}" --}}
            {{$attributes->merge(['class'=>"rounded-lg absolute z-50 mt-2 p-1  shadow-xs w-max min-w-48 max-w-[calc(100vw-2rem)] bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm overflow-hidden"])}}
            style="display: none;"
            {{-- A keyboard "click" has no detail. The trigger is the place a dialog later returns focus to. --}}
            @click="open = false; if ($event.detail === 0) focusTrigger()">
        <div>
            {{ $content }}
        </div>
    </div>
</div>
