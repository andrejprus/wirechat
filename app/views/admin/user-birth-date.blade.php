<form wire:submit="correctBirthDate">
    <x-wirechat::card :title="__('account::birth.label')" :icon="$sectionGlyphs['birth_date'] ?? 'cake'">
        @if (! $hasBirthDate)
            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('account::birth.unset') }}</p>
        @endif
        <x-wirechat::field :label="__('account::birth.label')" :icon="$fieldGlyphs['birth_date'] ?? 'info'">
            <x-wirechat::input type="date" wire:model="birthDate" min="1900-01-01" autocomplete="off" class="wc-input" />
        </x-wirechat::field>
        @error('birthDate') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
        <x-wirechat::button type="submit" size="sm" variant="primary" icon="check" class="self-start" wire:loading.attr="disabled" wire:target="correctBirthDate">{{ __('account::birth.correct') }}</x-wirechat::button>
    </x-wirechat::card>
</form>
