@if ($pager['pages'] > 1)
    <div class="flex items-center justify-between gap-2">
        <x-wirechat::button size="sm" icon="previous" wire:click="previousPage" wire:loading.attr="disabled" :disabled="$pager['page'] === 1">
            {{ __('account::admin.previous') }}
        </x-wirechat::button>
        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::admin.page', $pager) }}</p>
        <x-wirechat::button size="sm" icon="next" wire:click="nextPage" wire:loading.attr="disabled" :disabled="$pager['page'] === $pager['pages']">
            {{ __('account::admin.next') }}
        </x-wirechat::button>
    </div>
@endif
