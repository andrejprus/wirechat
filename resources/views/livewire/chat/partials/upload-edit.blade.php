{{-- Opens the editor of one pending photo. The editor listens on the composer. --}}
<x-wirechat::button variant="plain" data-wc-no-drag data-wc-edit-photo="{{ $upload->getFilename() }}" data-src="{{ $upload->temporaryUrl() }}"
    data-name="{{ $upload->getClientOriginalName() }}" data-tags="{{ json_encode($tags) }}" dusk="edit-photo"
    wire:loading.attr="disabled" wire:target="_removeUpload,sendMessage"
    aria-label="{{ __('wirechat::media.editor.edit', ['file' => $upload->getClientOriginalName()]) }}"
    title="{{ __('wirechat::media.editor.edit', ['file' => $upload->getClientOriginalName()]) }}"
    class="absolute -top-2 -start-2 z-10 inline-flex min-h-7 min-w-7 max-w-full cursor-pointer items-center justify-center gap-1 rounded-full bg-zinc-900/75 px-1.5 text-xs text-white outline-hidden hover:bg-zinc-900 focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-progress">
    <x-wirechat::glyph name="edit" bare class="size-4" stroke="2" />
    @if ($tags)
        <span class="truncate" dir="auto">{{ '@'.implode(' @', array_column($tags, 'name')) }}</span>
    @endif
</x-wirechat::button>
