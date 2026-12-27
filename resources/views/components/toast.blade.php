<div x-data="wirechatToast" @wirechat-toast.window="announce($event.detail)">
    @include('wirechat::livewire.scripts')
    <div role="status" aria-live="polite" aria-atomic="true" class="sr-only" x-text="announcement"></div>

    <div
    @mouseenter="hold('hover', true)"
    @mouseleave="hold('hover', false)"
    @focusin="hold('focus', true)"
    @focusout="hold('focus', false)"
    x-show="bannerVisible"
    x-transition:enter="wc-enter"
    x-transition:enter-start="opacity-0 motion-safe:-translate-y-10"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="wc-leave"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 motion-safe:-translate-y-10"
   
    
    class="wc-gradient-surface fixed sm:top-2 top-0 z-[100] inset-x-0 sm:max-w-md mx-auto sm:ml-auto w-full h-auto py-2.5 mr-2 duration-300 ease-out bg-white dark:bg-zinc-900 shadow-md sm:border border-zinc-200 dark:border-zinc-700 rounded-md text-zinc-900 dark:text-zinc-100" x-cloak>
    <div class="flex items-center justify-between w-full h-full  px-3 mx-auto max-w-7xl ">
        <div class="flex items-center gap-3 w-full h-full ">

            <span x-show="type=='warning'" x-cloak aria-hidden="true" class="grid size-7 shrink-0 place-items-center rounded-full bg-yellow-500/15 text-yellow-500">
                <x-wirechat::glyph name="warning" class="m-0!" />
            </span>
            <span x-show="type=='info'" x-cloak aria-hidden="true" class="grid size-7 shrink-0 place-items-center rounded-full bg-blue-500/15 text-blue-500">
                <x-wirechat::glyph name="info" class="m-0!" />
            </span>
            <span x-show="type=='error'" x-cloak aria-hidden="true" class="grid size-7 shrink-0 place-items-center rounded-full bg-red-500/15 text-red-500">
                <x-wirechat::glyph name="warning" class="m-0!" />
            </span>
            <span x-show="type=='danger'" x-cloak aria-hidden="true" class="grid size-7 shrink-0 place-items-center rounded-full bg-red-500/15 text-red-500">
                <x-wirechat::glyph name="warning" class="m-0!" />
            </span>
            <span x-show="type=='success'" x-cloak aria-hidden="true" class="grid size-7 shrink-0 place-items-center rounded-full bg-green-500/15 text-green-500">
                <x-wirechat::glyph name="check" class="m-0!" />
            </span>

            <p
                class="text-xs"
                :class="{
                    'text-yellow-700 dark:text-yellow-300': type === 'warning',
                    'text-blue-700 dark:text-blue-300': type === 'info',
                    'text-red-700 dark:text-red-300': type === 'error' || type === 'danger',
                    'text-green-700 dark:text-green-300': type === 'success',
                    'text-zinc-900 dark:text-zinc-100': !['warning', 'info', 'error', 'danger', 'success'].includes(type),
                }"
                x-text="message"></p>
        </div>

        <x-wirechat::button variant="icon" aria-label="{{ __('wirechat::chat.accessibility.close') }}" x-on:click="closeToast()" class="size-9!">
            <x-wirechat::glyph name="x" />
        </x-wirechat::button>
    </div>
</div>
    <x-wirechat::failure-notice page />
</div>
