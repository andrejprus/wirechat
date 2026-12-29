<ul class="wc-settings-group grid grid-cols-1 gap-1 p-2 @lg:grid-cols-2">
    @foreach ($choices as $choice)
        <li class="flex min-w-0 items-center gap-1" wire:key="status-choice-{{ $choice['id'] }}">
            <x-wirechat::button variant="plain" wire:click="useChoice({{ $choice['id'] }})" x-on:click="showForm()" dusk="status-choice-{{ $choice['id'] }}"
                class="flex min-h-11 min-w-0 flex-1 cursor-pointer items-center gap-3 rounded-lg px-2 text-start text-sm outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-white dark:hover:bg-zinc-800">
                <span class="w-5 shrink-0 text-center" aria-hidden="true">
                    @if (filled($choice['emoji']))
                        {{ $choice['emoji'] }}
                    @else
                        <x-wirechat::glyph name="chat" bare class="size-5 text-zinc-500 dark:text-zinc-400" />
                    @endif
                </span>
                <span class="min-w-0 flex-1 truncate" dir="auto">{{ $choice['text'] }}</span>
            </x-wirechat::button>
            @if ($editable)
                <x-wirechat::header-button class="size-11! shrink-0" wire:click="editChoice({{ $choice['id'] }})" x-on:click="showForm()" wire:loading.attr="disabled"
                    aria-label="{{ __('wirechat::status.edit', ['name' => $choice['text']]) }}" title="{{ __('wirechat::status.edit', ['name' => $choice['text']]) }}" dusk="status-choice-edit-{{ $choice['id'] }}">
                    <x-wirechat::glyph name="edit" bare class="size-5 text-zinc-500 dark:text-zinc-400" />
                </x-wirechat::header-button>
            @endif
            <x-wirechat::header-button class="size-11! shrink-0" wire:click="removeChoice({{ $choice['id'] }})" data-wc-danger
                wire:confirm="{{ __('wirechat::status.remove_confirm', ['name' => $choice['text']]) }}" wire:loading.attr="disabled"
                aria-label="{{ __('wirechat::status.remove', ['name' => $choice['text']]) }}" title="{{ __('wirechat::status.remove', ['name' => $choice['text']]) }}" dusk="status-choice-remove-{{ $choice['id'] }}">
                <x-wirechat::glyph name="trash" bare class="size-5 text-red-600 dark:text-red-400" />
            </x-wirechat::header-button>
        </li>
    @endforeach
</ul>
