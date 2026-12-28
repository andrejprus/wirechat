{{-- A window at the side of the screen that the server renders, on a component with a close() action.
     It slides in, scrolls inside itself, keeps to the safe area, and Escape and Back close it. The
     slot holds a button that calls close() and carries x-ref="close". --}}
@props(['label'])

<aside role="dialog" aria-label="{{ $label }}" x-data="wirechatSheet" x-on:keydown.escape.window="close()"
    {{ $attributes->class('wc-sheet wc-slide-end fixed inset-y-0 end-0 z-40 flex w-full max-w-md flex-col gap-4 overflow-y-auto overscroll-contain border-s border-zinc-200 bg-zinc-50 p-4 text-zinc-900 shadow-2xl dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-100') }}>
    {{ $slot }}
</aside>
