{{-- A question or a list in the browser's own dialog. The caller gives its width, padding and dark surface; its Alpine provider closes it. "stop-escape" keeps Escape from whatever is behind. --}}
@props(['stopEscape' => false])

<dialog wire:ignore.self x-on:close="closed()" x-on:click="closeOnBackdrop($event)" @if ($stopEscape) x-on:keydown.escape.stop @endif {{ $attributes->class('wc-dialog-fade m-auto rounded-2xl border border-zinc-200 bg-white text-zinc-900 wc-shadow-raised backdrop:bg-black/50 dark:border-zinc-700') }}>{{ $slot }}</dialog>
