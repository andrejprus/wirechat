@if ($this->editing === null)
    <x-wirechat::button size="sm" icon="plus" class="self-start" wire:click="edit('')">{{ __('account::reasons_admin.create') }}</x-wirechat::button>
@endif
@if ($this->editing !== null)
    <form wire:submit="save" wire:key="reason-form-{{ $this->editing }}" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
        <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="edit" />{{ $this->editing === '' ? __('account::reasons_admin.create') : $this->editing }}</h3>
        @if ($this->editing === '')
            @include('app::admin.field', ['name' => 'form.slug', 'label' => __('account::reasons_admin.code'), 'long' => false])
            <x-wirechat::label class="flex flex-col gap-1">
                {{ __('account::reasons_admin.category') }}
                <x-wirechat::select wire:model="form.category" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::label>
        @endif
        <x-wirechat::label class="flex flex-col gap-1">
            {{ __('account::announcements.language') }}
            <x-wirechat::select wire:model.live="language" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                @foreach ($locales as $code => $label)
                    <option value="{{ $code }}">{{ $label }}</option>
                @endforeach
            </x-wirechat::select>
        </x-wirechat::label>
        <div wire:key="reason-texts-{{ $this->language }}" class="flex flex-col gap-3">
            @include('app::admin.field', ['name' => 'names.'.$this->language, 'label' => __('account::reasons_admin.name'), 'long' => false])
            @include('app::admin.field', ['name' => 'texts.'.$this->language, 'label' => __('account::reasons_admin.text'), 'long' => true])
        </div>
        @include('app::admin.field', ['name' => 'form.keywords', 'label' => __('account::reasons_admin.keywords'), 'long' => false])
        <div class="flex flex-wrap items-end gap-3">
            @include('app::admin.field', ['name' => 'form.severity', 'label' => __('account::reasons_admin.severity'), 'long' => false, 'inputType' => 'number'])
            <x-wirechat::label class="flex flex-col gap-1">
                {{ __('account::restrictions.type') }}
                <x-wirechat::select wire:model="form.type" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    <option value="">{{ __('account::reasons_admin.built_in') }}</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}">{{ __('account::restrictions.types.'.$type) }}</option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::label>
            @include('app::admin.field', ['name' => 'form.days', 'label' => __('account::reasons_admin.days'), 'long' => false, 'inputType' => 'number'])
            @include('app::admin.field', ['name' => 'form.position', 'label' => __('account::reasons_admin.position'), 'long' => false, 'inputType' => 'number'])
        </div>
        @foreach (['comment_required', 'appealable', 'enabled'] as $flag)
            <x-wirechat::label wire:key="flag-{{ $flag }}" class="flex items-center gap-2">
                <x-wirechat::input type="checkbox" wire:model="form.{{ $flag }}" class="size-4 accent-primary-600" />
                {{ __('account::reasons_admin.'.$flag) }}
            </x-wirechat::label>
        @endforeach
        <div class="flex gap-2">
            <x-wirechat::button type="submit" size="sm" icon="check" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
            <x-wirechat::button size="sm" icon="x" wire:click="cancel">{{ __('account::announcements.cancel') }}</x-wirechat::button>
        </div>
    </form>
@endif
