<x-wirechat::subject-header :title="$group['name']">
    <x-slot:back>
        <x-wirechat::button size="sm" variant="subtle" icon="previous" wire:click="back" wire:loading.attr="disabled">{{ __('account::admin.groups.back') }}</x-wirechat::button>
    </x-slot:back>
    <x-slot:picture>
        <x-wirechat::avatar :src="$group['avatar']['src']" group class="size-16" />
    </x-slot:picture>
    <x-slot:actions>
        <x-wirechat::button size="sm" icon="download" wire:click="exportGroup" wire:loading.attr="disabled">{{ __('account::moderation.filters.export') }}</x-wirechat::button>
        @if ($canManage)
            <x-wirechat::button size="sm" variant="primary" icon="shield" wire:click="manage({{ $group['id'] }})">{{ __('account::restrictions.manage') }}</x-wirechat::button>
        @endif
        @if ($canRemove)
            <x-wirechat::button size="sm" variant="danger" icon="trash" wire:click="askRemove({{ $group['id'] }})">{{ __('account::admin.groups.delete') }}</x-wirechat::button>
        @endif
    </x-slot:actions>
</x-wirechat::subject-header>
@if ($this->removingId === $group['id'])
    @include('app::admin.remove-group')
@endif
<div class="flex gap-1 overflow-x-auto border-b border-zinc-200 pb-2 text-sm dark:border-zinc-800">
    @foreach ($tabs as $name => [$icon, $label])
        <x-wirechat::button wire:key="tab-{{ $name }}" variant="plain" :icon="$icon" wire:click="showTab('{{ $name }}')" :aria-pressed="$tab === $name ? 'true' : 'false'"
            @class(['inline-flex min-h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 font-medium whitespace-nowrap outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500',
                'bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-200' => $tab === $name,
                'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800' => $tab !== $name])>{{ $label }}</x-wirechat::button>
    @endforeach
</div>
@if ($tab === 'members' && $canManage)
    <x-wirechat::card>
        <div class="grid items-end gap-3 @3xl:grid-cols-[minmax(0,1fr)_auto_minmax(0,14rem)]">
            @include('app::admin.field', ['name' => 'memberEmail', 'label' => __('account::groups.manage.member_email'), 'long' => false, 'inputType' => 'email'])
            <x-wirechat::button size="sm" icon="user-plus" class="min-h-10" wire:click="addMember" wire:loading.attr="disabled">{{ __('account::groups.manage.add') }}</x-wirechat::button>
            @include('app::admin.field', ['name' => 'limitUntil', 'label' => __('account::groups.manage.read_only_until'), 'long' => false, 'inputType' => 'date'])
        </div>
    </x-wirechat::card>
@endif
