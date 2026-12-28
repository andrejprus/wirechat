@include('app::admin.field', ['name' => 'password', 'label' => __('account::announcements.password'), 'long' => false, 'inputType' => 'password'])

@if ($this->editingId === null)
    <x-wirechat::button size="sm" icon="plus" class="self-start" wire:click="edit(0)">{{ __('account::announcements.create') }}</x-wirechat::button>
@else
    <form wire:submit="save" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 text-sm dark:border-zinc-700">
        <x-wirechat::label class="flex flex-col gap-1">
            {{ __('account::announcements.language') }}
            <x-wirechat::select wire:model.live="language" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                @foreach ($locales as $code => $label)
                    <option value="{{ $code }}">{{ $label }}</option>
                @endforeach
            </x-wirechat::select>
        </x-wirechat::label>
        <div wire:key="texts-{{ $this->language }}" class="flex flex-col gap-3">
            @include('app::admin.field', ['name' => 'titles.'.$this->language, 'label' => __('account::announcements.title'), 'long' => false])
            @include('app::admin.field', ['name' => 'bodies.'.$this->language, 'label' => __('account::announcements.body'), 'long' => true])
        </div>
        @error('titles.*') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
        @error('bodies.*') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
        <div class="flex flex-wrap items-end gap-3">
            <x-wirechat::label class="flex flex-col gap-1">
                {{ __('account::announcements.columns.audience') }}
                <x-wirechat::select wire:model="form.audience" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    @foreach (['all', 'locale', 'country', 'group'] as $audience)
                        <option value="{{ $audience }}">{{ __('account::announcements.audiences.'.$audience) }}</option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::label>
            @include('app::admin.field', ['name' => 'form.audience_value', 'label' => __('account::announcements.audience_value'), 'long' => false])
            <x-wirechat::label class="flex flex-col gap-1">
                {{ __('account::announcements.importance') }}
                <x-wirechat::select wire:model="form.importance" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    @foreach ([1, 2, 3] as $importance)
                        <option value="{{ $importance }}">{{ __('account::announcements.importances.'.$importance) }}</option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::label>
            @include('app::admin.field', ['name' => 'form.starts', 'label' => __('account::announcements.columns.starts'), 'long' => false, 'inputType' => 'datetime-local'])
            @include('app::admin.field', ['name' => 'form.ends', 'label' => __('account::announcements.columns.ends'), 'long' => false, 'inputType' => 'datetime-local'])
        </div>
        <fieldset class="flex flex-wrap gap-3">
            <legend class="mb-1 font-medium">{{ __('account::announcements.columns.channels') }}</legend>
            @foreach (['banner', 'chat', 'mail'] as $channel)
                <x-wirechat::label class="flex items-center gap-2">
                    <x-wirechat::input type="checkbox" value="{{ $channel }}" wire:model="channels" class="size-4 accent-primary-600" />
                    {{ __('account::announcements.channels.'.$channel) }}
                </x-wirechat::label>
            @endforeach
        </fieldset>
        @error('channels') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
        <x-wirechat::label class="flex items-center gap-2">
            <x-wirechat::input type="checkbox" wire:model="form.needs_confirmation" class="size-4 accent-primary-600" />
            {{ __('account::announcements.needs_confirmation') }}
        </x-wirechat::label>
        <div class="flex gap-2">
            <x-wirechat::button type="submit" size="sm" icon="check" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
            <x-wirechat::button size="sm" icon="x" wire:click="cancel">{{ __('account::announcements.cancel') }}</x-wirechat::button>
        </div>
    </form>
@endif
