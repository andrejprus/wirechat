<div class="flex flex-wrap items-center gap-3">
    <x-wirechat::button size="sm" icon="previous" wire:click="back" wire:loading.attr="disabled">{{ __('account::admin.groups.back') }}</x-wirechat::button>
    <x-wirechat::avatar :src="$group['avatar']['src']" group class="size-14" />
    <h2 class="min-w-0 flex-1 font-semibold wrap-anywhere" dir="auto">{{ $group['name'] }}</h2>
    <x-wirechat::button size="sm" icon="download" wire:click="exportGroup" wire:loading.attr="disabled">{{ __('account::moderation.filters.export') }}</x-wirechat::button>
    @if ($canManage)
        <x-wirechat::button size="sm" icon="shield" wire:click="manage({{ $group['id'] }})">{{ __('account::restrictions.manage') }}</x-wirechat::button>
    @endif
    @if ($canRemove)
        <x-wirechat::button size="sm" icon="trash" class="!text-red-700 dark:!text-red-400" wire:click="askRemove({{ $group['id'] }})">{{ __('account::admin.groups.delete') }}</x-wirechat::button>
    @endif
</div>
@if ($this->removingId === $group['id'])
    @include('app::admin.remove-group')
@endif
<div class="flex flex-wrap gap-1 border-b border-zinc-200 pb-2 text-sm dark:border-zinc-700">
    @foreach ($tabs as $name => $icon)
        <x-wirechat::button wire:key="tab-{{ $name }}" size="sm" :icon="$icon" wire:click="showTab('{{ $name }}')" :aria-pressed="$tab === $name ? 'true' : 'false'"
            @class(['!bg-zinc-200 dark:!bg-zinc-700' => $tab === $name])>{{ __('account::groups.tabs.'.$name) }}</x-wirechat::button>
    @endforeach
</div>
@if ($tab === 'members' && $canManage)
    <div class="flex flex-wrap items-end gap-2 text-sm">
        @include('app::admin.field', ['name' => 'memberEmail', 'label' => __('account::groups.manage.member_email'), 'long' => false, 'inputType' => 'email'])
        <x-wirechat::button size="sm" icon="user-plus" wire:click="addMember" wire:loading.attr="disabled">{{ __('account::groups.manage.add') }}</x-wirechat::button>
        @include('app::admin.field', ['name' => 'limitUntil', 'label' => __('account::groups.manage.read_only_until'), 'long' => false, 'inputType' => 'date'])
    </div>
@endif
