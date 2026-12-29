@if ($this->templateId === null)
    <x-wirechat::button size="sm" variant="primary" icon="plus" class="mx-4 self-start" wire:click="editTemplate(0)">{{ __('account::templates.add') }}</x-wirechat::button>
@else
<wc-admin-reveal data-record="{{ $this->templateId }}" class="block">
    <form wire:submit="saveTemplate">
        <x-wirechat::card :title="$this->templateId === 0 ? __('account::templates.add') : __('account::roles.edit')" icon="copy">
            <div class="flex min-w-0 flex-col gap-3">
                <div class="grid gap-3 @lg:grid-cols-2">
                    <x-wirechat::field :label="__('account::templates.kind')" :icon="$fieldGlyphs['kind'] ?? 'info'">
                        <x-wirechat::select glyph="file" :glyphs="$adminGlyphs" wire:model="template.kind">
                            @foreach ($kinds as $kind)
                                <option value="{{ $kind }}">{{ __('account::templates.kinds.'.$kind) }}</option>
                            @endforeach
                        </x-wirechat::select>
                    </x-wirechat::field>
                    <x-wirechat::field :label="__('account::announcements.language')" :icon="$fieldGlyphs['language'] ?? 'info'">
                        <x-wirechat::select glyph="globe" wire:model.live="language">
                            @foreach ($locales as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </x-wirechat::select>
                    </x-wirechat::field>
                </div>
                @include('app::admin.field', ['name' => 'template.title', 'label' => __('account::templates.title'), 'long' => false])
                <div wire:key="template-body-{{ $this->language }}">
                    @include('app::admin.field', ['name' => 'bodies.'.$this->language, 'label' => __('account::templates.body'), 'long' => true])
                </div>
                @error('bodies.'.config('app.fallback_locale', 'en')) <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                <div class="wc-bar">
                    <x-wirechat::button type="submit" size="sm" variant="primary" icon="check" wire:loading.attr="disabled">{{ __('account::templates.save') }}</x-wirechat::button>
                    <x-wirechat::button size="sm" icon="x" wire:click="cancel">{{ __('account::announcements.cancel') }}</x-wirechat::button>
                </div>
            </div>
        </x-wirechat::card>
    </form>
</wc-admin-reveal>
@endif
