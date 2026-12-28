<div>
    @if ($this->kind !== '')
        <aside role="dialog" aria-label="{{ __('account::extras.peek') }}" x-data x-on:keydown.escape.window="$wire.close()"
            class="fixed inset-y-0 end-0 z-40 flex w-full max-w-md flex-col gap-3 overflow-y-auto border-s border-zinc-200 bg-white p-4 text-zinc-900 shadow-xl dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
            <div class="flex items-center gap-2">
                <x-wirechat::link :href="$url" class="inline-flex items-center gap-1 text-sm underline"><x-wirechat::glyph name="open" />{{ __('account::usercard.open') }}</x-wirechat::link>
                <x-wirechat::button variant="icon" icon="x" class="ms-auto" wire:click="close" aria-label="{{ __('wirechat::chat.accessibility.close') }}"></x-wirechat::button>
            </div>
            <livewire:app.admin.record :kind="$this->kind" :record="$this->record" :wire:key="'peek-'.$this->kind.'-'.$this->record" />
        </aside>
    @endif
</div>
