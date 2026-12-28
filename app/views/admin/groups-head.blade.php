@if ($this->deleted)
    <p role="status" class="flex items-center gap-2 rounded-lg bg-zinc-100 p-3 text-sm dark:bg-zinc-800"><x-wirechat::glyph name="trash" />{{ __('account::groups.removal.done') }}</p>
@endif

@if ($canCreate)
    <details class="rounded-lg border border-zinc-200 p-2 text-sm dark:border-zinc-700" wire:key="create-group">
        <summary class="flex cursor-pointer items-center gap-2"><x-wirechat::glyph name="plus" />{{ __('account::groups.manage.create') }}</summary>
        <form wire:submit="createGroup" class="mt-2 flex flex-wrap items-end gap-2">
            @include('app::admin.field', ['name' => 'create.name', 'label' => __('account::groups.fields.name'), 'long' => false])
            @include('app::admin.field', ['name' => 'create.owner', 'label' => __('account::groups.manage.owner_email'), 'long' => false, 'inputType' => 'email'])
            <x-wirechat::label class="flex flex-col gap-1">
                {{ __('account::groups.columns.type') }}
                <x-wirechat::select wire:model="create.type" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    <option value=""></option>
                    <option value="private">{{ __('account::groups.states.private') }}</option>
                    <option value="public">{{ __('account::groups.states.public') }}</option>
                </x-wirechat::select>
                @error('create.type') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
            </x-wirechat::label>
            <x-wirechat::button type="submit" size="sm" icon="plus" wire:loading.attr="disabled">{{ __('account::groups.manage.create') }}</x-wirechat::button>
        </form>
    </details>
@endif
