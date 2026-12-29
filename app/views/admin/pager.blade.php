@if ($pager['pages'] > 1)
    <div class="flex items-center justify-between gap-2 border-t border-zinc-200 px-4 py-3 dark:border-zinc-800">
        <x-wirechat::button size="sm" icon="previous" wire:click="previousPage" wire:loading.attr="disabled" :disabled="$pager['page'] === 1">
            {{ __('account::admin.previous') }}
        </x-wirechat::button>
        <p class="min-w-0 truncate text-sm text-zinc-500 tabular-nums dark:text-zinc-400">{{ __('account::admin.page', $pager) }}</p>
        <x-wirechat::button size="sm" icon="next" wire:click="nextPage" wire:loading.attr="disabled" :disabled="$pager['page'] === $pager['pages']">
            {{ __('account::admin.next') }}
        </x-wirechat::button>
    </div>
@endif
