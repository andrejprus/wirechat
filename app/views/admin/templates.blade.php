@if ($templates)
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::templates.use') }}</span>
        @foreach ($templates as $id => $title)
            <x-wirechat::button wire:key="template-{{ $id }}" size="sm" icon="copy" wire:click="{{ $method }}({{ $id }})" dir="auto">{{ $title }}</x-wirechat::button>
        @endforeach
    </div>
@endif
