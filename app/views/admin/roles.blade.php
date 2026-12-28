@if ($this->saved)
    <p role="status" class="flex items-center gap-2 rounded-lg bg-zinc-100 p-3 dark:bg-zinc-800"><x-wirechat::glyph name="check" />{{ __('account::usercard.done') }}</p>
@endif

@include('app::admin.field', ['name' => 'password', 'label' => __('account::roles.password'), 'long' => false, 'inputType' => 'password'])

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
            @foreach ($choices as $id => $name)
                <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
        </x-wirechat::select>
        @error('assign.role') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
    </x-wirechat::label>
    @include('app::admin.field', ['name' => 'assign.expires', 'label' => __('account::roles.expires'), 'long' => false, 'inputType' => 'date'])
    <x-wirechat::button type="submit" size="sm" icon="user-plus" wire:loading.attr="disabled">{{ __('account::roles.assign') }}</x-wirechat::button>
</form>
