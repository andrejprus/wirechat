{{-- The one window of the product: the browser's own dialog. It fades in and out, scrolls inside
     itself within the visible screen, traps the focus, and Escape closes it; its Alpine provider
     opens it with dialogLayer(), so that the phone's Back closes it too. The caller gives width,
     padding and dark surface. "surface" false leaves the whole look to the caller, for a window
     that fills the screen. "stop-escape" keeps Escape from whatever is behind. --}}
@props(['stopEscape' => false, 'surface' => true])

<dialog wire:ignore.self @unless ($attributes->has('x-on:close')) x-on:close="closed()" @endunless @unless ($attributes->has('x-on:click')) x-on:click="closeOnBackdrop($event)" @endunless
    @if ($stopEscape) x-on:keydown.escape.stop @endif {{ $attributes->class(['wc-dialog-fade', 'wc-window m-auto rounded-2xl border border-zinc-200 bg-white text-zinc-900 wc-shadow-raised backdrop:bg-black/50 dark:border-zinc-700' => $surface]) }}>{{ $slot }}</dialog>
