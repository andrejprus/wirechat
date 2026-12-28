{{-- The destructive actions at the bottom of an info panel. --}}
@props(['items' => []])
@if ($items !== [])
    <x-wirechat::info.card {{ $attributes }}>
        @foreach ($items as $item)
            <x-wirechat::info.row danger data-wc-danger data-wc-confirm-label="{{ $item['label'] }}" wire:click="{{ $item['action'] }}" wire:confirm="{{ $item['confirm'] }}" wire:loading.attr="disabled" wire:target="{{ $item['action'] }}">
                <x-wirechat::icon :icon="$item['icon']" default="wirechat::icons.trash" :icon-attributes="$item['iconAttributes']" class="size-5 shrink-0" />
                <span class="min-w-0">
                    <span class="block">{{ $item['label'] }}</span>
                    @if ($item['helper'] !== null)
                        <span class="block text-sm text-zinc-600 dark:text-zinc-400">{{ $item['helper'] }}</span>
                    @endif
                </span>
            </x-wirechat::info.row>
        @endforeach
    </x-wirechat::info.card>
@endif
