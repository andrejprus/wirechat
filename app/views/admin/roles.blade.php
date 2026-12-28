<div class="flex flex-col gap-4 text-sm wrap-anywhere">
    @include('app::admin.loading')
    @if ($this->saved)
        <p role="status" class="flex items-center gap-2 rounded-lg bg-zinc-100 p-3 dark:bg-zinc-800"><x-wirechat::glyph name="check" />{{ __('account::usercard.done') }}</p>
    @endif

    @include('app::admin.field', ['name' => 'password', 'label' => __('account::roles.password'), 'long' => false, 'inputType' => 'password'])

    <ul class="flex flex-col gap-3">
        @foreach ($roles as $role)
            <li wire:key="role-{{ $role['id'] }}" class="flex flex-col gap-2 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="flex min-w-0 flex-1 items-center gap-2 font-semibold"><x-wirechat::glyph name="shield" />{{ $role['name'] }}</h3>
                    @if ($role['editable'])
                        <x-wirechat::button size="sm" icon="edit" wire:click="edit({{ $role['id'] }})">{{ __('account::roles.edit') }}</x-wirechat::button>
                    @endif
                    @unless ($role['builtIn'])
                        <x-wirechat::button size="sm" icon="trash" class="!text-red-700 dark:!text-red-400" wire:click="removeRole({{ $role['id'] }})" wire:confirm="{{ __('account::roles.remove') }}?">{{ __('account::roles.remove') }}</x-wirechat::button>
                    @endunless
                </div>
                @if ($role['description'])
                    <p dir="auto">{{ $role['description'] }}</p>
                @endif
                <p class="text-zinc-500 dark:text-zinc-400">{{ implode(' · ', $role['abilities']) }}</p>
                <ul class="flex flex-col gap-1">
                    @foreach ($role['members'] as $member)
                        <li wire:key="held-{{ $member['id'] }}" class="flex flex-wrap items-center gap-2">
                            <x-wirechat::avatar :src="$member['avatar']['src']" class="size-8" />
                            <span class="min-w-0 flex-1">
                                <span class="font-medium" dir="auto">{{ $member['name'] }}</span>
                                <span class="block text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ __('account::roles.assigned', ['name' => $member['by'] ?? '—', 'date' => $member['at']]) }}
                                    @if ($member['until']) · {{ __('account::roles.until', ['date' => $member['until']]) }} @endif
                                    @if ($member['expired']) · {{ __('account::roles.expired') }} @endif
                                </span>
                            </span>
                            <x-wirechat::button size="sm" icon="user-minus" wire:click="revoke({{ $member['id'] }})" wire:loading.attr="disabled">{{ __('account::roles.revoke') }}</x-wirechat::button>
                        </li>
                    @endforeach
                </ul>
            </li>
        @endforeach
    </ul>

    @if ($this->editingId === null)
        <x-wirechat::button size="sm" icon="plus" class="self-start" wire:click="edit(0)">{{ __('account::roles.create') }}</x-wirechat::button>
    @else
        <form wire:submit="saveRole" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
            @if ($editingCustom)
                @include('app::admin.field', ['name' => 'form.name', 'label' => __('account::roles.name'), 'long' => false])
            @endif
            @include('app::admin.field', ['name' => 'form.description', 'label' => __('account::roles.description'), 'long' => true])
            <fieldset class="grid gap-2 sm:grid-cols-2">
                <legend class="mb-1 font-medium">{{ __('account::roles.rights') }}</legend>
                @foreach ($abilities as $ability => $label)
                    <x-wirechat::label wire:key="ability-{{ $ability }}" class="flex items-center gap-2">
                        <x-wirechat::input type="checkbox" value="{{ $ability }}" wire:model="rights" class="size-4 accent-primary-600" />
                        {{ $label }}
                    </x-wirechat::label>
                @endforeach
            </fieldset>
            <x-wirechat::button type="submit" size="sm" icon="check" class="self-start" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
        </form>
    @endif

    <form wire:submit="assignRole" class="flex flex-wrap items-end gap-2 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
        @include('app::admin.field', ['name' => 'assign.email', 'label' => __('account::roles.email'), 'long' => false, 'inputType' => 'email'])
        <x-wirechat::label class="flex flex-col gap-1">
            {{ __('account::roles.role') }}
            <x-wirechat::select wire:model="assign.role" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                <option value=""></option>
                @foreach ($roles as $role)
                    <option value="{{ $role['id'] }}">{{ $role['name'] }}</option>
                @endforeach
            </x-wirechat::select>
            @error('assign.role') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
        </x-wirechat::label>
        @include('app::admin.field', ['name' => 'assign.expires', 'label' => __('account::roles.expires'), 'long' => false, 'inputType' => 'date'])
        <x-wirechat::button type="submit" size="sm" icon="user-plus" wire:loading.attr="disabled">{{ __('account::roles.assign') }}</x-wirechat::button>
    </form>
</div>
