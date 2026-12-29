<div class="flex min-w-0 flex-col gap-1.5">
    <x-wirechat::label for="admin-{{ $name }}" title="{{ $label }}" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ $label }}</x-wirechat::label>
    @if ($long)
        <x-wirechat::textarea id="admin-{{ $name }}" wire:model="{{ $name }}" rows="3" maxlength="2000" class="wc-textarea"></x-wirechat::textarea>
    @elseif ($live ?? false)
        <x-wirechat::input id="admin-{{ $name }}" type="{{ $inputType ?? 'text' }}" maxlength="500" autocomplete="off" wire:model.live.debounce="{{ $name }}" class="wc-input" />
    @else
        <x-wirechat::input id="admin-{{ $name }}" type="{{ $inputType ?? 'text' }}" maxlength="500" autocomplete="off" wire:model="{{ $name }}" class="wc-input" />
    @endif
    @error($name)
        <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
    @enderror
</div>
