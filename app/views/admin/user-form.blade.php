<form wire:submit="saveCard">
    <x-wirechat::card :title="__('account::profile.heading')" icon="edit">
        @if ($canPhoto)
            <div class="flex flex-wrap items-end gap-2">
                <x-wirechat::field :label="__('account::users.new_photo')">
                    <x-wirechat::input type="file" wire:model="photo" accept=".jpg,.jpeg,.png,.webp" class="wc-file text-sm" />
                </x-wirechat::field>
                @if ($hasPhoto)
                    <x-wirechat::button size="sm" icon="trash" wire:click="removePhoto" data-wc-danger wire:loading.attr="disabled" wire:confirm="{{ __('account::users.remove_photo') }}?">{{ __('account::users.remove_photo') }}</x-wirechat::button>
                @endif
            </div>
            @error('photo') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
        @endif

        @foreach (['name' => __('app::auth.fields.name'), 'username' => __('account::profile.username'), 'email' => __('app::auth.fields.email'), 'city' => __('account::profile.city'), 'bio' => __('account::profile.bio'), 'interests' => __('account::profile.interests')] as $field => $label)
            <x-wirechat::field :label="$label" wire:key="card-{{ $field }}">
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
            <x-wirechat::field :label="__('account::profile.'.$field)" wire:key="card-{{ $field }}">
                <x-wirechat::select wire:model="card.{{ $field }}" class="wc-select">
                    <option value=""></option>
                    @foreach ($choices as $choice)
                        <option value="{{ $choice['value'] }}">{{ $choice['label'] }}</option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::field>
        @endforeach
        <x-wirechat::field :label="__('account::profile.locale')">
            <x-wirechat::select wire:model="card.locale" class="wc-select">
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
