@if ($this->saved)
    <x-wirechat::notice>{{ __('account::usercard.done') }}</x-wirechat::notice>
@endif

<x-wirechat::card>
    <div class="max-w-sm">@include('app::admin.field', ['name' => 'password', 'label' => __('account::roles.password'), 'long' => false, 'inputType' => 'password'])</div>
    <form wire:submit="assignRole" class="grid items-end gap-3 border-t border-zinc-200 pt-3 @3xl:grid-cols-[minmax(0,1fr)_minmax(0,14rem)_minmax(0,12rem)_auto] dark:border-zinc-800">
        @include('app::admin.field', ['name' => 'assign.email', 'label' => __('account::roles.email'), 'long' => false, 'inputType' => 'email'])
        <div>
            <x-wirechat::field :label="__('account::roles.role')">
                <x-wirechat::select wire:model="assign.role" class="wc-select">
                    <option value=""></option>
                    @foreach ($choices as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::field>
            @error('assign.role') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
        </div>
        @include('app::admin.field', ['name' => 'assign.expires', 'label' => __('account::roles.expires'), 'long' => false, 'inputType' => 'date'])
        <x-wirechat::button type="submit" size="sm" icon="user-plus" class="min-h-10" wire:loading.attr="disabled">{{ __('account::roles.assign') }}</x-wirechat::button>
    </form>
</x-wirechat::card>

@if ($this->editingId === null)
    <x-wirechat::button size="sm" variant="primary" icon="plus" class="self-start" wire:click="edit(0)">{{ __('account::roles.create') }}</x-wirechat::button>
@else
    <form wire:submit="saveRole">
        <x-wirechat::card :title="$this->editingId === 0 ? __('account::roles.create') : __('account::roles.edit')" icon="shield">
            <div class="flex max-w-2xl flex-col gap-3">
                @if ($editingCustom)
                    @include('app::admin.field', ['name' => 'form.name', 'label' => __('account::roles.name'), 'long' => false])
                @endif
                @include('app::admin.field', ['name' => 'form.description', 'label' => __('account::roles.description'), 'long' => true])
            </div>
            <fieldset class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,16rem),1fr))] gap-x-4 gap-y-1 text-sm">
                <legend class="mb-2 font-medium">{{ __('account::roles.rights') }}</legend>
                @foreach ($abilities as $ability => $label)
                    <x-wirechat::check wire:key="ability-{{ $ability }}" value="{{ $ability }}" wire:model="rights">{{ $label }}</x-wirechat::check>
                @endforeach
            </fieldset>
            <x-wirechat::button type="submit" size="sm" variant="primary" icon="check" class="self-start" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
        </x-wirechat::card>
    </form>
@endif
