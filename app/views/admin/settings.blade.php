<div class="flex flex-col gap-4 text-sm">
    @include('app::admin.loading')
    <div class="flex flex-wrap gap-1 border-b border-zinc-200 pb-2 dark:border-zinc-700">
        @foreach ($groups as $name)
            <x-wirechat::button wire:key="group-{{ $name }}" size="sm" icon="sliders" wire:click="open('{{ $name }}')" :aria-pressed="$this->group === $name ? 'true' : 'false'"
                @class(['!bg-zinc-200 dark:!bg-zinc-700' => $this->group === $name])>{{ __('account::settings.groups.'.$name) }}</x-wirechat::button>
        @endforeach
    </div>
    @if ($this->notice)
        <p role="status" class="flex items-center gap-2 rounded-lg bg-zinc-100 p-3 dark:bg-zinc-800"><x-wirechat::glyph name="check" />{{ __('account::settings.notices.'.$this->notice) }}</p>
    @endif

    <form wire:submit="save" class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @foreach ($fields as $field)
            <div wire:key="setting-{{ $field['name'] }}" class="flex flex-col gap-1 py-3">
                @if ($field['type'] === 'bool')
                    <x-wirechat::label class="flex items-center gap-2 font-medium">
                        <x-wirechat::input type="checkbox" wire:model="form.{{ $field['name'] }}" class="size-4 accent-primary-600" />
                        {{ $field['label'] }}
                    </x-wirechat::label>
                @elseif ($field['type'] === 'choice')
                    <x-wirechat::label class="flex flex-col gap-1 font-medium">
                        {{ $field['label'] }}
                        <x-wirechat::select wire:model="form.{{ $field['name'] }}" class="rounded-lg border border-zinc-200 bg-white py-1.5 font-normal text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                            <option value=""></option>
                            @foreach ($field['options'] as $value => $option)
                                <option value="{{ $value }}">{{ $option }}</option>
                            @endforeach
                        </x-wirechat::select>
                    </x-wirechat::label>
                    @error('form.'.$field['name']) <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                @elseif ($field['type'] === 'image')
                    <x-wirechat::label class="flex flex-col gap-1 font-medium">
                        {{ $field['label'] }}
                        <x-wirechat::input type="file" wire:model="uploads.{{ $field['name'] }}" accept=".png,.jpg,.jpeg,.webp" />
                    </x-wirechat::label>
                    @error('uploads.'.$field['name']) <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                @else
                    @include('app::admin.field', ['name' => 'form.'.$field['name'], 'label' => $field['label'], 'long' => $field['type'] === 'text',
                        'inputType' => match ($field['type']) { 'int' => 'number', 'email' => 'email', 'date' => 'date', default => 'text' }])
                @endif
                <p class="flex flex-wrap items-center gap-x-3 text-xs text-zinc-500 dark:text-zinc-400">
                    <span>{{ __('account::settings.current') }}: <span dir="auto">{{ $field['current'] ?: '—' }}</span></span>
                    <span>{{ __('account::settings.standard') }}: <span dir="auto">{{ $field['standard'] ?: '—' }}</span></span>
                    @if ($field['stored'])
                        <span>{{ __('account::settings.changed_by', ['name' => $field['by'] ?? '—', 'time' => $field['at']]) }}</span>
                        <x-wirechat::button size="sm" icon="reset" wire:click="restoreDefault('{{ $field['key'] }}')" wire:loading.attr="disabled">{{ __('account::settings.restore') }}</x-wirechat::button>
                    @endif
                </p>
            </div>
        @endforeach
        <div class="flex flex-wrap items-end gap-2 py-3">
            @if ($this->group === 'security')
                @include('app::admin.field', ['name' => 'password', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])
            @endif
            <x-wirechat::button type="submit" size="sm" icon="check" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
            @if ($this->group === 'mail')
                <x-wirechat::button size="sm" icon="send" wire:click="sendTestMail" wire:loading.attr="disabled">{{ __('account::settings.test_mail') }}</x-wirechat::button>
            @endif
        </div>
    </form>
</div>
