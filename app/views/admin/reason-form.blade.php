@if ($this->editing === null)
    <x-wirechat::button size="sm" variant="primary" icon="plus" class="mx-4 self-start" wire:click="edit('')">{{ __('account::reasons_admin.create') }}</x-wirechat::button>
@endif
@if ($this->editing !== null)
<wc-admin-reveal data-record="{{ $this->editing }}" class="block">
    <form wire:submit="save" wire:key="reason-form-{{ $this->editing }}">
        <x-wirechat::card :title="$this->editing === '' ? __('account::reasons_admin.create') : $this->editing" :icon="$sectionGlyphs['reason'] ?? 'list'">
            <div class="grid gap-3 @3xl:grid-cols-2">
                @if ($this->editing === '')
                    @include('app::admin.field', ['name' => 'form.slug', 'label' => __('account::reasons_admin.code'), 'long' => false])
                    <x-wirechat::field :label="__('account::reasons_admin.category')" :icon="$fieldGlyphs['category'] ?? 'info'">
                        <x-wirechat::select glyph="list" :glyphs="$categoryGlyphs ?? []" wire:model="form.category">
                            @foreach ($categories as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </x-wirechat::select>
                    </x-wirechat::field>
                @endif
                <x-wirechat::field :label="__('account::announcements.language')" :icon="$fieldGlyphs['language'] ?? 'info'">
                    <x-wirechat::select glyph="globe" wire:model.live="language">
                        @foreach ($locales as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </x-wirechat::select>
                </x-wirechat::field>
            </div>
            <div wire:key="reason-texts-{{ $this->language }}" class="flex min-w-0 flex-col gap-3">
                @include('app::admin.field', ['name' => 'names.'.$this->language, 'label' => __('account::reasons_admin.name'), 'long' => false])
                @include('app::admin.field', ['name' => 'texts.'.$this->language, 'label' => __('account::reasons_admin.text'), 'long' => true])
            </div>
            @if ($this->language !== $fallback)
                @error('names.'.$fallback) <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
            @endif
            @include('app::admin.field', ['name' => 'form.keywords', 'label' => __('account::reasons_admin.keywords'), 'long' => false])
            <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,11rem),1fr))] items-end gap-3">
                @include('app::admin.field', ['name' => 'form.severity', 'label' => __('account::reasons_admin.severity'), 'long' => false, 'inputType' => 'number'])
                <x-wirechat::field :label="__('account::restrictions.type')" :icon="$fieldGlyphs['restriction_type'] ?? 'info'">
                    <x-wirechat::select glyph="ban" :glyphs="$adminGlyphs + ($choiceGlyphs['restriction_type'] ?? [])" wire:model="form.type">
                        <option value="">{{ __('account::reasons_admin.built_in') }}</option>
                        @foreach ($types as $type)
                            <option value="{{ $type }}">{{ __('account::restrictions.types.'.$type) }}</option>
                        @endforeach
                    </x-wirechat::select>
                </x-wirechat::field>
                @include('app::admin.field', ['name' => 'form.days', 'label' => __('account::reasons_admin.days'), 'long' => false, 'inputType' => 'number'])
                @include('app::admin.field', ['name' => 'form.position', 'label' => __('account::reasons_admin.position'), 'long' => false, 'inputType' => 'number'])
            </div>
            <div class="flex flex-col gap-1">
                @foreach (['comment_required', 'appealable', 'enabled'] as $flag)
                    <x-wirechat::check :icon="$fieldGlyphs[$flag] ?? 'info'" wire:key="flag-{{ $flag }}" wire:model="form.{{ $flag }}">{{ __('account::reasons_admin.'.$flag) }}</x-wirechat::check>
                @endforeach
            </div>
            <div class="wc-bar">
                <x-wirechat::button type="submit" size="sm" variant="primary" icon="check" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
                <x-wirechat::button size="sm" icon="x" wire:click="cancel">{{ __('account::announcements.cancel') }}</x-wirechat::button>
            </div>
        </x-wirechat::card>
    </form>
</wc-admin-reveal>
@endif
