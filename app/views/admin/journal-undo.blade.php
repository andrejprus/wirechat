<div class="flex flex-col gap-3">
    @if ($outcome !== null)
        <x-wirechat::notice icon="info">{{ __('account::extras.'.$outcome) }}</x-wirechat::notice>
    @endif
    @if ($undoEntry !== null)
        <form wire:submit="undo">
            <x-wirechat::card :title="__('account::extras.undo').': '.$undoLabel" icon="reply">
                @if ($askPassword)
                    <div class="max-w-sm">@include('app::admin.field', ['name' => 'password', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])</div>
                @endif
                <div class="flex flex-wrap gap-2">
                    <x-wirechat::button type="submit" size="sm" variant="primary" icon="reply" wire:loading.attr="disabled" wire:target="undo">{{ __('account::extras.undo') }}</x-wirechat::button>
                    <x-wirechat::button size="sm" icon="x" wire:click="cancelUndo">{{ __('account::announcements.cancel') }}</x-wirechat::button>
                </div>
            </x-wirechat::card>
        </form>
    @endif
</div>
