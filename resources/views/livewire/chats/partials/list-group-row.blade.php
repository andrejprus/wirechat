<li wire:key="{{ $held ? 'held' : 'group' }}-{{ $group['id'] }}" class="flex min-h-14 items-center gap-3 px-4">
    <x-wirechat::label class="flex min-w-0 flex-1 cursor-pointer items-center gap-3 self-stretch">
        <x-wirechat::checkbox wire:model.live="pickedGroups" value="{{ $group['id'] }}" aria-label="{{ __('wirechat::lists.select_person', ['name' => $group['name']]) }}" />
        <span class="grid size-9 shrink-0 place-items-center"><x-wirechat::glyph name="users" bare class="size-5 {{ $held ? 'text-emerald-600 dark:text-emerald-400' : 'text-zinc-500' }}" /></span>
        <span class="min-w-0 flex-1 truncate" dir="auto">{{ $group['name'] }}</span>
    </x-wirechat::label>
    <x-wirechat::header-button wire:click="toggleGroup('{{ $group['id'] }}')" wire:loading.attr="disabled" wire:target="toggleGroup"
        aria-label="{{ __($held ? 'wirechat::lists.remove_person' : 'wirechat::lists.add_person', ['name' => $group['name']]) }}" title="{{ __($held ? 'wirechat::lists.remove_person' : 'wirechat::lists.add_person', ['name' => $group['name']]) }}">
        <x-wirechat::glyph :name="$held ? 'x' : 'plus'" bare class="size-4" />
    </x-wirechat::header-button>
</li>
