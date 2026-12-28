{{-- The one message of the product: what was saved, what failed. Any component sends a "wirechat-toast"
     event, see Concerns\SendsToasts. Printed by @wirechatAssets and by the back office. --}}
<div x-data="wirechatToast" x-on:wirechat-toast.window="announce($event.detail)"
    @if ($flashedToast) data-flashed="{{ json_encode($flashedToast) }}" @endif>
    @include('wirechat::livewire.scripts')
    <div role="status" aria-live="polite" aria-atomic="true" class="sr-only" x-text="polite"></div>
    <div role="alert" aria-live="assertive" aria-atomic="true" class="sr-only" x-text="assertive"></div>

    <div popover="manual" x-ref="stack" class="wc-toasts" data-wc-toasts>
        <template x-for="toast in toasts" :key="toast.id">
            <div class="wc-toast" x-bind:data-type="toast.type" x-bind:data-held="toast.held" x-bind:data-leaving="toast.leaving"
                x-bind:style="{ '--wc-toast-drag': toast.drag + 'px', '--wc-toast-time': toast.duration + 'ms', '--wc-toast-gone': toast.gone + 'ms' }"
                x-on:pointerenter="enter(toast.id, $event)" x-on:pointerleave="leave(toast.id, $event)"
                x-on:focusin="hold(toast.id)" x-on:focusout="release(toast.id)"
                x-on:pointerdown="press(toast.id, $event)" x-on:pointermove="move($event)"
                x-on:pointerup="lift(toast.id, $event)" x-on:pointercancel="lift(toast.id, $event)">
                <span class="wc-toast-icon" aria-hidden="true">
                    <span x-show="toast.emoji" x-text="toast.emoji" class="text-lg leading-none"></span>
                    <span x-show="!toast.emoji && toast.type === 'success'"><x-wirechat::glyph name="check" bare class="size-5" stroke="2.4" /></span>
                    <span x-show="!toast.emoji && toast.type === 'info'"><x-wirechat::glyph name="info" bare class="size-5" stroke="2" /></span>
                    <span x-show="!toast.emoji && toast.type === 'warning'"><x-wirechat::glyph name="warning" bare class="size-5" stroke="2" /></span>
                    <span x-show="!toast.emoji && toast.type === 'error'"><x-wirechat::glyph name="ban" bare class="size-5" stroke="2" /></span>
                </span>
                <span class="min-w-0 flex-1 wrap-anywhere" dir="auto">
                    <span x-show="toast.title" x-text="toast.title" class="block text-sm font-semibold"></span>
                    <span x-text="toast.message" class="block text-sm" x-bind:class="toast.title ? 'text-zinc-600 dark:text-zinc-300' : 'font-medium'"></span>
                    <span x-show="toast.detail" x-text="toast.detail" class="block text-xs text-zinc-500 dark:text-zinc-400"></span>
                </span>
                <x-wirechat::button variant="icon" aria-label="{{ __('wirechat::chat.accessibility.close') }}" x-on:click="closeToast(toast.id)" class="size-10!" icon="x"></x-wirechat::button>
                <span class="wc-toast-time" aria-hidden="true"></span>
            </div>
        </template>
    </div>
    <x-wirechat::failure-notice page />
</div>
