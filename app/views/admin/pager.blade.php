<div class="flex items-center gap-2 border-t border-zinc-200 px-4 py-3 @max-3xl:gap-1.5 @max-3xl:px-3 @max-md:gap-1 @max-md:px-2 dark:border-zinc-800">
    <p role="status" class="me-auto min-w-0 text-sm whitespace-nowrap text-zinc-500 tabular-nums @max-md:text-xs @max-md:whitespace-normal dark:text-zinc-400">{{ $narrowed ? __('account::admin.found', ['found' => $pager['found'], 'total' => $pager['total']]) : __('account::admin.total', ['total' => $pager['total']]) }}</p>
    <x-wirechat::field :label="__('account::usercard.per_page')" :icon="$fieldGlyphs['per_page'] ?? 'list'" class="shrink-0 flex-row items-center [&>span]:whitespace-nowrap @max-3xl:[&>span]:sr-only">
        <x-wirechat::select glyph="list" wire:model.live.number="perPage" class="@max-md:[&_.wc-choice-trigger]:min-w-0 @max-md:[&_.wc-choice-trigger]:gap-1 @max-md:[&_.wc-choice-trigger]:px-1.5 @max-md:[&_[data-wc-picker-chosen]]:hidden">
            @foreach ($sizes as $value)
                <option value="{{ $value }}">{{ $value }}</option>
            @endforeach
        </x-wirechat::select>
    </x-wirechat::field>
    @if ($pager['pages'] > 1)
        <x-wirechat::button size="sm" icon="previous" class="shrink-0 @max-3xl:px-2.5 @max-md:px-1.5" wire:click="previousPage" wire:loading.attr="disabled" :disabled="$pager['page'] === 1" title="{{ __('account::admin.previous') }}">
            <span class="@max-3xl:sr-only">{{ __('account::admin.previous') }}</span>
        </x-wirechat::button>
        <p class="shrink-0 text-sm whitespace-nowrap text-zinc-500 tabular-nums @max-md:text-xs dark:text-zinc-400">
            <span class="@max-3xl:sr-only">{{ __('account::admin.page', $pager) }}</span>
            <span class="hidden @max-3xl:inline" aria-hidden="true">{{ $pager['page'] }} / {{ $pager['pages'] }}</span>
        </p>
        <x-wirechat::button size="sm" icon="next" class="shrink-0 @max-3xl:px-2.5 @max-md:px-1.5" wire:click="nextPage" wire:loading.attr="disabled" :disabled="$pager['page'] === $pager['pages']" title="{{ __('account::admin.next') }}">
            <span class="@max-3xl:sr-only">{{ __('account::admin.next') }}</span>
        </x-wirechat::button>
    @endif
</div>
