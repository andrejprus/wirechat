
@props([
    'position'=>'bottom',
    'popoverOffset'=>'20'

    ]
)
<div x-data="wirechatPopover"
    x-on:resize.window="positionPopover()"
    x-on:keydown.escape="closePopover($event)"
    class="relative overflow-visible">
    @once
        @include('wirechat::livewire.scripts')
    @endonce

<button {{$trigger->attributes->class(["flex items-center cursor-pointer hover:scale-105 transition-transform justify-center disabled:cursor-progress"] )}} type="button" x-ref="popoverButton" @click="togglePopover()" aria-expanded="false" x-bind:aria-expanded="popoverOpen.toString()">
     {{$trigger}}
</button>

<div x-ref="popover"
    x-anchor.offset.17="$refs.popoverButton"  
    x-show="popoverOpen"

    @click.away="popoverOpen = false"
    class="wc-fade-in min-w-[13rem] max-w-fit"
    x-cloak
    @click="closePopover($event)">
    <div 
    
    
    x-ref="popoverInner" x-show="popoverOpen" class="w-full p-2 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-secondary)]  border border-[var(--wc-light-secondary)]  dark:border-[var(--wc-dark-primary)] rounded-lg wc-shadow-raised">
        <div x-show="popoverArrow && popoverPosition == 'bottom'" class="absolute top-0 inline-block w-5 mt-px overflow-hidden -translate-x-2 -translate-y-2.5 left-1/2"><div class="w-2.5 h-2.5 origin-bottom-left transform rotate-45 bg-white border-t border-l rounded-xs"></div></div>
        <div x-show="popoverArrow  && popoverPosition == 'top'" class="absolute bottom-0 inline-block w-5 mb-px overflow-hidden -translate-x-2 translate-y-2.5 left-1/2"><div class="w-2.5 h-2.5 origin-top-left transform -rotate-45 bg-white border-b border-l rounded-xs"></div></div>
        <div class="grid gap-4">
            {{$slot}}
        </div>
    </div>
</div>
</div>
