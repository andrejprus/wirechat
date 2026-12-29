
<wc-admin-reveal data-record="{{ $ending['id'] ?? '' }}" class="block">
    <x-wirechat::card>
        <div class="max-w-sm">@include('app::admin.field', ['name' => 'password', 'label' => __('account::roles.password'), 'long' => false, 'inputType' => 'password'])</div>
        <form wire:submit="assignRole" class="grid items-end gap-3 border-t border-zinc-200 pt-3 @3xl:grid-cols-[minmax(0,1fr)_minmax(0,14rem)_minmax(0,12rem)_auto] dark:border-zinc-800">
            @include('app::admin.field', ['name' => 'assign.email', 'label' => __('account::roles.email'), 'long' => false, 'inputType' => 'email'])
            <div>
                <x-wirechat::field :label="__('account::roles.role')" :icon="$fieldGlyphs['role'] ?? 'info'">
                    <x-wirechat::select glyph="shield" wire:model="assign.role">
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
        @if ($ending)
            <form wire:submit="saveEnd" wire:key="role-end-{{ $ending['id'] }}" class="flex min-w-0 flex-col gap-2 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                <p class="truncate text-sm font-medium" title="{{ $ending['title'] }}" dir="auto">{{ $ending['title'] }}</p>
                <div class="flex min-w-0 flex-col gap-2 @2xl:flex-row @2xl:items-end">
                    <div class="w-full min-w-0 @2xl:max-w-xs">
                        @include('app::admin.field', ['name' => 'heldUntil', 'label' => __('account::roles.expires'), 'long' => false, 'inputType' => 'date'])
                    </div>
                    <div class="wc-bar">
                        <x-wirechat::button type="submit" size="sm" variant="primary" icon="check" class="min-h-10" wire:loading.attr="disabled">{{ __('account::lists.save_changes') }}</x-wirechat::button>
                        <x-wirechat::button size="sm" icon="x" class="min-h-10" wire:click="cancelEnd">{{ __('account::announcements.cancel') }}</x-wirechat::button>
                    </div>
                </div>
            </form>
        @endif
    </x-wirechat::card>
</wc-admin-reveal>

@if ($this->editingId === null)
    <x-wirechat::button size="sm" variant="primary" icon="plus" class="mx-4 self-start" wire:click="edit(0)">{{ __('account::roles.create') }}</x-wirechat::button>
@else
<wc-admin-reveal data-record="{{ $this->editingId }}" class="block">
    <form wire:submit="saveRole">
        <x-wirechat::card :title="$this->editingId === 0 ? __('account::roles.create') : __('account::roles.edit')" icon="shield">
            <div class="grid min-w-0 items-start gap-3 @4xl:grid-cols-2">
                @if ($editingCustom)
                    @include('app::admin.field', ['name' => 'form.name', 'iconKey' => 'role', 'label' => __('account::roles.name'), 'long' => false])
                @endif
                @include('app::admin.field', ['name' => 'form.description', 'label' => __('account::roles.description'), 'long' => true])
            </div>
            <fieldset class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,16rem),1fr))] gap-x-4 gap-y-1 text-sm">
                <legend class="mb-2 font-medium"><x-wirechat::glyph :name="$sectionGlyphs['rights'] ?? 'shield'" />{{ __('account::roles.rights') }}</legend>
                @foreach ($abilities as $ability => $label)
                    <x-wirechat::check wire:key="ability-{{ $ability }}" value="{{ $ability }}" :icon="$abilityGlyphs[$ability] ?? 'shield'" wire:model="rights">{{ $label }}</x-wirechat::check>
                @endforeach
            </fieldset>
            <div class="wc-bar">
                <x-wirechat::button type="submit" size="sm" variant="primary" icon="check" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
                <x-wirechat::button size="sm" icon="x" wire:click="cancel">{{ __('account::announcements.cancel') }}</x-wirechat::button>
            </div>
        </x-wirechat::card>
    </form>
</wc-admin-reveal>
@endif
