{{-- Moves one pending upload a place. It runs in the Alpine "attachments" scope of the composer. --}}
@props([
    'upload',
    'by',
    'disabled' => false,
])

<button type="button" data-wc-no-drag data-wc-move="{{ $by }}" aria-label="{{ __($by < 0 ? 'wirechat::chat.reorder.earlier' : 'wirechat::chat.reorder.later', ['file' => $upload->getClientOriginalName()]) }}" @disabled($disabled)
    x-on:click="move($el)"
    class="pointer-events-auto grid size-7 cursor-pointer place-items-center rounded-full bg-zinc-900/65 text-white outline-hidden hover:bg-zinc-900 focus-visible:ring-2 focus-visible:ring-primary-500 disabled:invisible">
    <svg aria-hidden="true" class="size-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $by < 0 ? 'm15 6-6 6 6 6' : 'm9 6 6 6-6 6' }}" /></svg>
</button>
