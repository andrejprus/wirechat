<div class="flex flex-col gap-1">
    <x-wirechat::label for="admin-{{ $name }}" class="text-sm">{{ $label }}</x-wirechat::label>
    @if ($long)
        <x-wirechat::textarea id="admin-{{ $name }}" wire:model="{{ $name }}" rows="2" maxlength="2000"
            class="rounded-lg border border-zinc-200 bg-white px-2 py-1.5 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"></x-wirechat::textarea>
    @elseif ($live ?? false)
        <x-wirechat::input id="admin-{{ $name }}" type="{{ $inputType ?? 'text' }}" maxlength="500" autocomplete="off" wire:model.live.debounce="{{ $name }}"
            class="rounded-lg border border-zinc-200 bg-white px-2 py-1.5 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
    @else
        <x-wirechat::input id="admin-{{ $name }}" type="{{ $inputType ?? 'text' }}" maxlength="500" autocomplete="off" wire:model="{{ $name }}"
            class="rounded-lg border border-zinc-200 bg-white px-2 py-1.5 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
    @endif
    @error($name)
        <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
    @enderror
</div>
