<div>
    <div hidden wire:ignore data-wc-pending="peek" class="pointer-events-none fixed inset-y-0 end-0 z-50 w-full max-w-md">
        <x-wirechat::skeleton-cover shape="info" :count="4" class="h-full" />
    </div>

    @if ($this->kind !== '')
        <x-wirechat::side-sheet :label="__('account::extras.peek')" wire:key="peek">
            <div class="flex items-center gap-2">
                <x-wirechat::link :href="$url" class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm font-medium outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:bg-zinc-800"><x-wirechat::glyph name="open" />{{ __('account::usercard.open') }}</x-wirechat::link>
                <x-wirechat::button variant="icon" icon="x" class="ms-auto" x-on:click="close()" x-ref="close" aria-label="{{ __('wirechat::chat.accessibility.close') }}"></x-wirechat::button>
            </div>
            <livewire:app.admin.record :kind="$this->kind" :record="$this->record" :wire:key="'peek-'.$this->kind.'-'.$this->record" />
        </x-wirechat::side-sheet>
    @endif
</div>
