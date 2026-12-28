@if ($this->deleted)
    <x-wirechat::notice icon="trash">{{ __('account::groups.removal.done') }}</x-wirechat::notice>
@endif

@if ($canCreate)
    <x-wirechat::disclosure :title="__('account::groups.manage.create')" icon="plus" wire:key="create-group">
        <form wire:submit="createGroup" class="grid items-end gap-3 @3xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,12rem)_auto]">
            @include('app::admin.field', ['name' => 'create.name', 'label' => __('account::groups.fields.name'), 'long' => false])
            @include('app::admin.field', ['name' => 'create.owner', 'label' => __('account::groups.manage.owner_email'), 'long' => false, 'inputType' => 'email'])
            <div>
                <x-wirechat::field :label="__('account::groups.columns.type')">
                    <x-wirechat::select glyph="users" :glyphs="$adminGlyphs" wire:model="create.type">
                        <option value=""></option>
                        <option value="private">{{ __('account::groups.states.private') }}</option>
                        <option value="public">{{ __('account::groups.states.public') }}</option>
                    </x-wirechat::select>
                </x-wirechat::field>
                @error('create.type') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
            </div>
            <x-wirechat::button type="submit" size="sm" variant="primary" icon="plus" class="min-h-10" wire:loading.attr="disabled">{{ __('account::groups.manage.create') }}</x-wirechat::button>
        </form>
    </x-wirechat::disclosure>
@endif
