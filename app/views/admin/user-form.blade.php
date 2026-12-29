<form wire:submit="saveCard">
    <x-wirechat::card :title="__('account::profile.heading')" icon="edit">
        @if ($canPhoto)
            <div class="flex min-w-0 items-end gap-2">
                <x-wirechat::field :label="__('account::users.new_photo')" :icon="$fieldGlyphs['photo'] ?? 'info'" class="flex-1">
                    <x-wirechat::input type="file" wire:model="photo" accept=".jpg,.jpeg,.png,.webp" class="wc-file text-sm" />
                </x-wirechat::field>
                @if ($hasPhoto)
                    <x-wirechat::button size="sm" class="shrink-0" icon="trash" wire:click="removePhoto" data-wc-danger wire:loading.attr="disabled" wire:confirm="{{ __('account::users.remove_photo') }}?">{{ __('account::users.remove_photo') }}</x-wirechat::button>
                @endif
            </div>
            @error('photo') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
        @endif

        @if ($textStatus !== '')
            <div class="flex min-w-0 items-center gap-2">
                <span class="flex min-w-0 flex-1 items-center gap-1.5" title="{{ __('wirechat::status.title') }}: {{ $textStatus }}"><x-wirechat::glyph :name="$fieldGlyphs['status_text'] ?? 'smile'" flush class="shrink-0" /><span class="truncate" dir="auto">{{ __('wirechat::status.title') }}: {{ $textStatus }}</span></span>
                <x-wirechat::button size="sm" class="shrink-0" icon="trash" wire:click="removeStatus" data-wc-danger wire:loading.attr="disabled"
                    wire:confirm="{{ __('wirechat::status.clear') }}?">{{ __('wirechat::status.clear') }}</x-wirechat::button>
            </div>
        @endif

        @foreach (['name' => __('app::auth.fields.name'), 'username' => __('account::profile.username'), 'email' => __('app::auth.fields.email'), 'city' => __('account::profile.city'), 'bio' => __('account::profile.bio'), 'interests' => __('account::profile.interests')] as $field => $label)
            <x-wirechat::field :label="$label" :icon="$fieldGlyphs[$field] ?? 'info'" wire:key="card-{{ $field }}">
                <x-wirechat::input type="text" wire:model="card.{{ $field }}" maxlength="500" autocomplete="off" class="wc-input" />
            </x-wirechat::field>
            @error('card.'.$field) <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
            @error('details.'.$field) <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
            @if ($field === 'email')
                @include('app::admin.field', ['name' => 'emailSecret', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])
                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('account::security.hint') }}</p>
            @endif
        @endforeach

        @foreach (['occupation' => $occupations, 'country_code' => $countries, 'timezone' => $zones] as $field => $choices)
            <x-wirechat::field :label="__('account::profile.'.$field)" :icon="$fieldGlyphs[$field] ?? 'info'" wire:key="card-{{ $field }}">
                <x-wirechat::select :glyph="$fieldGlyphs[$field] ?? 'globe'" wire:model="card.{{ $field }}">
                    <option value=""></option>
                    @foreach ($choices as $choice)
                        <option value="{{ $choice['value'] }}">{{ trim(($choice['flag'] ?? '').' '.$choice['label']) }}</option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::field>
        @endforeach
        <x-wirechat::field :label="__('account::background.marital_status')" :icon="$fieldGlyphs['marital_status'] ?? 'info'">
            <x-wirechat::select glyph="heart" :glyphs="$statusGlyphs" wire:model="card.marital_status">
                <option value="">{{ __('account::background.not_specified') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status['value'] }}">{{ $status['label'] }}</option>
                @endforeach
            </x-wirechat::select>
        </x-wirechat::field>
        @foreach ($entries as $list => $rows)
            <div wire:key="card-{{ $list }}" class="flex flex-col gap-1">
                <p class="flex min-w-0 items-center gap-1.5 font-semibold"><x-wirechat::glyph :name="$sectionGlyphs[$list] ?? 'list'" flush class="shrink-0" /><span class="truncate">{{ __('account::background.'.$list) }}</span></p>
                @forelse ($rows as $index => $row)
                    <div wire:key="card-{{ $list }}-{{ $index }}" class="flex min-w-0 items-center gap-2">
                        <span class="min-w-0 flex-1 truncate" title="{{ $row['label'] }}: {{ $row['url'] ?? $row['value'] }}">{{ $row['label'] }}: {{ $row['url'] ?? $row['value'] }}</span>
                        <x-wirechat::button size="sm" class="shrink-0" icon="trash" wire:click="removeCardEntry('{{ $list }}', {{ $index }})" data-wc-danger wire:loading.attr="disabled"
                            wire:confirm="{{ __('account::background.remove_question') }}">{{ __('account::background.remove') }}</x-wirechat::button>
                    </div>
                @empty
                    <x-wirechat::empty-state :icon="$sectionGlyphs[$list] ?? 'inbox'" compact>{{ __('account::admin.empty') }}</x-wirechat::empty-state>
                @endforelse
                @error('details.'.$list) <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
            </div>
        @endforeach
        <x-wirechat::field :label="__('account::profile.locale')" :icon="$fieldGlyphs['locale'] ?? 'info'">
            <x-wirechat::select glyph="globe" wire:model="card.locale">
                <option value=""></option>
                @foreach ($locales as $code => $language)
                    <option value="{{ $code }}">{{ $language }}</option>
                @endforeach
            </x-wirechat::select>
        </x-wirechat::field>

        @include('app::admin.field', ['name' => 'tags', 'label' => __('account::usercard.tags'), 'long' => false])
        @include('app::admin.field', ['name' => 'notes', 'label' => __('account::restrictions.note'), 'long' => true])
        <x-wirechat::button type="submit" size="sm" variant="primary" icon="check" class="self-start" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
    </x-wirechat::card>
</form>
