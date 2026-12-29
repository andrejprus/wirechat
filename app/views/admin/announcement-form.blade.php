<wc-admin-reveal data-record="{{ $ending['id'] ?? '' }}" class="block">
    <x-wirechat::card>
        <div class="max-w-sm">@include('app::admin.field', ['name' => 'password', 'label' => $ending ? __('account::restrictions.password') : __('account::announcements.password'), 'long' => false, 'inputType' => 'password'])</div>
        @if ($ending)
            <form wire:submit="saveEnd" wire:key="announcement-end-{{ $ending['id'] }}" class="flex min-w-0 flex-col gap-2 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                <p class="truncate text-sm font-medium" title="{{ $ending['title'] }}" dir="auto">{{ $ending['title'] }}</p>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('account::announcements.only_end') }}</p>
                <div class="flex min-w-0 flex-col gap-2 @2xl:flex-row @2xl:items-end">
                    <div class="w-full min-w-0 @2xl:max-w-xs">
                        @include('app::admin.field', ['name' => 'endsAt', 'label' => __('account::announcements.columns.ends'), 'long' => false, 'inputType' => 'datetime-local'])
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
    <x-wirechat::button size="sm" variant="primary" icon="plus" class="mx-4 self-start" wire:click="edit(0)">{{ __('account::announcements.create') }}</x-wirechat::button>
@else
<wc-admin-reveal data-record="{{ $this->editingId }}" class="block">
    <form wire:submit="save" class="text-sm">
        <x-wirechat::card :title="$this->editingId === 0 ? __('account::announcements.create') : __('account::roles.edit')" icon="megaphone">
            <div class="flex min-w-0 flex-col gap-3">
                <div class="w-full max-w-xs">
                    <x-wirechat::field :label="__('account::announcements.language')" :icon="$fieldGlyphs['language'] ?? 'info'">
                        <x-wirechat::select glyph="globe" wire:model.live="language">
                            @foreach ($locales as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </x-wirechat::select>
                    </x-wirechat::field>
                </div>
                <div wire:key="texts-{{ $this->language }}" class="flex flex-col gap-3">
                    @include('app::admin.field', ['name' => 'titles.'.$this->language, 'label' => __('account::announcements.title'), 'long' => false])
                    @include('app::admin.field', ['name' => 'bodies.'.$this->language, 'label' => __('account::announcements.body'), 'long' => true])
                </div>
                @error('titles.*') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                @error('bodies.*') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                <div class="grid gap-3 @lg:grid-cols-2 @4xl:grid-cols-3 @7xl:grid-cols-5">
                    <x-wirechat::field :label="__('account::announcements.columns.audience')" :icon="$fieldGlyphs['audience'] ?? 'info'">
                        <x-wirechat::select glyph="users" :glyphs="$adminGlyphs" wire:model.live="form.audience" wire:loading.attr="disabled" wire:target="form.audience">
                            @foreach (['all', 'locale', 'country', 'group'] as $audience)
                                <option value="{{ $audience }}">{{ __('account::announcements.audiences.'.$audience) }}</option>
                            @endforeach
                        </x-wirechat::select>
                    </x-wirechat::field>
                    @if (($this->form['audience'] ?? null) === 'country')
                        <div wire:key="announcement-country" class="flex min-w-0 flex-col gap-1.5">
                            <x-wirechat::field :label="__('account::profile.country_code')" :icon="$fieldGlyphs['country'] ?? 'info'">
                                <x-wirechat::select glyph="globe" wire:model="form.audience_value">
                                    <option value=""></option>
                                    @foreach ($countries as $country)
                                        <option value="{{ $country['value'] }}">{{ $country['flag'] }} {{ $country['label'] }}</option>
                                    @endforeach
                                </x-wirechat::select>
                            </x-wirechat::field>
                            @error('form.audience_value') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                        </div>
                    @elseif (($this->form['audience'] ?? null) === 'locale')
                        <div wire:key="announcement-locale" class="flex min-w-0 flex-col gap-1.5">
                            <x-wirechat::field :label="__('account::profile.locale')" :icon="$fieldGlyphs['locale'] ?? 'globe'">
                                <x-wirechat::select glyph="globe" wire:model="form.audience_value">
                                    <option value=""></option>
                                    @foreach ($locales as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </x-wirechat::select>
                            </x-wirechat::field>
                            @error('form.audience_value') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                        </div>
                    @elseif (($this->form['audience'] ?? null) === 'group')
                        <div wire:key="announcement-group" class="min-w-0">
                            @include('app::admin.field', ['name' => 'form.audience_value', 'label' => __('account::announcements.audience_value'), 'long' => false, 'iconKey' => 'group'])
                        </div>
                    @endif
                    <x-wirechat::field :label="__('account::announcements.importance')" :icon="$fieldGlyphs['importance'] ?? 'info'">
                        <x-wirechat::select glyph="megaphone" :glyphs="$choiceGlyphs['importance'] ?? []" wire:model="form.importance">
                            @foreach ([1, 2, 3] as $importance)
                                <option value="{{ $importance }}">{{ __('account::announcements.importances.'.$importance) }}</option>
                            @endforeach
                        </x-wirechat::select>
                    </x-wirechat::field>
                    @include('app::admin.field', ['name' => 'form.starts', 'label' => __('account::announcements.columns.starts'), 'long' => false, 'inputType' => 'datetime-local'])
                    @include('app::admin.field', ['name' => 'form.ends', 'label' => __('account::announcements.columns.ends'), 'long' => false, 'inputType' => 'datetime-local'])
                </div>
                <fieldset class="flex flex-wrap gap-x-4">
                    <legend class="mb-2 font-medium"><x-wirechat::glyph :name="$sectionGlyphs['channels'] ?? 'send'" />{{ __('account::announcements.columns.channels') }}</legend>
                    @foreach (['banner', 'chat', 'mail'] as $channel)
                        <x-wirechat::check value="{{ $channel }}" :icon="$fieldGlyphs[$channel] ?? 'send'" wire:model="channels">{{ __('account::announcements.channels.'.$channel) }}</x-wirechat::check>
                    @endforeach
                </fieldset>
                @error('channels') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                <x-wirechat::check :icon="$fieldGlyphs['needs_confirmation'] ?? 'check'" wire:model="form.needs_confirmation">{{ __('account::announcements.needs_confirmation') }}</x-wirechat::check>
                <div class="wc-bar">
                    <x-wirechat::button type="submit" size="sm" variant="primary" icon="check" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
                    <x-wirechat::button size="sm" icon="x" wire:click="cancel">{{ __('account::announcements.cancel') }}</x-wirechat::button>
                </div>
            </div>
        </x-wirechat::card>
    </form>
</wc-admin-reveal>
@endif
