<div class="flex min-w-0 flex-col gap-4 text-sm">
    <div class="grid min-w-0 items-start gap-x-1 gap-y-2 @4xl:grid-cols-[14rem_minmax(0,1fr)]">
        <nav aria-label="{{ __('account::settings.nav') }}" class="flex min-w-0 gap-1 overflow-x-auto px-1 py-1 @4xl:flex-col @4xl:overflow-visible">
            @foreach ($groups as $name)
                <x-wirechat::button wire:key="group-{{ $name }}" variant="plain" title="{{ __('account::settings.groups.'.$name) }}" :icon="$icons[$name] ?? 'sliders'" wire:click="open('{{ $name }}')" :aria-pressed="$this->group === $name ? 'true' : 'false'"
                    @class(['min-h-9 shrink-0 cursor-pointer rounded-lg px-3 py-2 text-start font-medium whitespace-nowrap outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 @4xl:truncate',
                        'bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-200' => $this->group === $name,
                        'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800' => $this->group !== $name])>{{ __('account::settings.groups.'.$name) }}</x-wirechat::button>
            @endforeach
        </nav>

        <div class="flex min-w-0 flex-col gap-3">
            @include('app::admin.loading', ['target' => 'open', 'except' => 'open'])

            <form wire:submit="save" wire:loading.delay.remove wire:target="open">
                <x-wirechat::card :title="__('account::settings.groups.'.$this->group)" :icon="$icons[$this->group] ?? 'sliders'" flush>
                    <div class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach ($fields as $field)
                            <div wire:key="setting-{{ $field['name'] }}" class="grid min-w-0 items-center gap-x-6 gap-y-1.5 px-4 py-2.5 @6xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                                <div class="wc-setting min-w-0">
                                @if ($field['type'] === 'bool')
                                    <x-wirechat::check :icon="$field['glyph'] ?? 'sliders'" wire:model="form.{{ $field['name'] }}">{{ $field['label'] }}</x-wirechat::check>
                                @elseif ($field['type'] === 'choice')
                                    <x-wirechat::field :label="$field['label']" :icon="$field['glyph'] ?? 'sliders'" title="{{ $field['label'] }}">
                                        <x-wirechat::select :glyph="$field['glyph'] ?? 'sliders'" :glyphs="$field['choices'] ?? $adminGlyphs" wire:model="form.{{ $field['name'] }}">
                                            <option value=""></option>
                                            @foreach ($field['options'] as $value => $option)
                                                <option value="{{ $value }}">{{ $option }}</option>
                                            @endforeach
                                        </x-wirechat::select>
                                    </x-wirechat::field>
                                    @error('form.'.$field['name']) <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                                @elseif ($field['type'] === 'image')
                                    <x-wirechat::field :label="$field['label']" :icon="$field['glyph'] ?? 'photo'" title="{{ $field['label'] }}">
                                        <x-wirechat::input type="file" wire:model="uploads.{{ $field['name'] }}" accept=".png,.jpg,.jpeg,.webp" class="wc-file text-sm" />
                                    </x-wirechat::field>
                                    @error('uploads.'.$field['name']) <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                                @else
                                    @include('app::admin.field', ['name' => 'form.'.$field['name'], 'label' => $field['label'], 'long' => $field['type'] === 'text',
                                        'inputType' => match ($field['type']) { 'int' => 'number', 'email' => 'email', 'date' => 'date', default => 'text' }])
                                @endif
                                </div>
                                <p class="flex min-h-9 min-w-0 items-center gap-x-4 text-xs text-zinc-500 dark:text-zinc-400">
                                    <span class="flex min-w-0 items-center gap-1" title="{{ __('account::settings.current') }}: {{ $field['current'] ?: '—' }}"><x-wirechat::glyph name="check" flush class="shrink-0" /><span class="truncate">{{ __('account::settings.current') }}: <span dir="auto">{{ $field['current'] ?: '—' }}</span></span></span>
                                    <span class="flex min-w-0 items-center gap-1" title="{{ __('account::settings.standard') }}: {{ $field['standard'] ?: '—' }}"><x-wirechat::glyph name="reset" flush class="shrink-0" /><span class="truncate">{{ __('account::settings.standard') }}: <span dir="auto">{{ $field['standard'] ?: '—' }}</span></span></span>
                                    @if ($field['stored'])
                                        <span class="flex min-w-0 items-center gap-1" title="{{ __('account::settings.changed_by', ['name' => $field['by'] ?? '—', 'time' => $field['at']]) }}"><x-wirechat::glyph name="edit" flush class="shrink-0" /><span class="truncate">{{ __('account::settings.changed_by', ['name' => $field['by'] ?? '—', 'time' => $field['at']]) }}</span></span>
                                        <x-wirechat::button size="sm" variant="subtle" icon="reset" class="ms-auto shrink-0" wire:click="restoreDefault('{{ $field['key'] }}')" wire:loading.attr="disabled">{{ __('account::settings.restore') }}</x-wirechat::button>
                                    @endif
                                </p>
                            </div>
                        @endforeach
                    </div>
                    <div class="sticky bottom-0 flex min-w-0 items-end gap-2 border-t border-zinc-200 bg-white px-4 py-3 dark:border-zinc-800 dark:bg-zinc-900">
                        @if ($this->group === 'security')
                            <div class="w-full max-w-xs min-w-0">@include('app::admin.field', ['name' => 'password', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])</div>
                        @endif
                        <x-wirechat::button type="submit" size="sm" variant="primary" icon="check" class="min-h-10" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
                        @if ($this->group === 'mail')
                            <x-wirechat::button size="sm" icon="send" class="min-h-10" wire:click="sendTestMail" wire:loading.attr="disabled">{{ __('account::settings.test_mail') }}</x-wirechat::button>
                        @endif
                    </div>
                </x-wirechat::card>
            </form>
        </div>
    </div>
</div>
