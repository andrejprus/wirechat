<div>
    @if ($outcome !== null)
        <p role="status" class="mb-3 text-sm">{{ __('account::extras.'.$outcome) }}</p>
    @endif
    @if ($undoEntry !== null)
        <form wire:submit="undo" class="mb-4 flex flex-col gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
            <p class="text-sm font-medium">{{ __('account::extras.undo') }}: {{ $undoLabel }}</p>
            @if ($askPassword)
                @include('app::admin.field', ['name' => 'password', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])
            @endif
            <div class="flex justify-end gap-2">
                <x-wirechat::button size="sm" icon="x" wire:click="cancelUndo">{{ __('account::announcements.cancel') }}</x-wirechat::button>
                <x-wirechat::button type="submit" size="sm" icon="reply" wire:loading.attr="disabled" wire:target="undo">{{ __('account::extras.undo') }}</x-wirechat::button>
            </div>
        </form>
    @endif
</div>
