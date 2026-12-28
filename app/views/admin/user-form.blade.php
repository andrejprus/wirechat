<form wire:submit="saveCard" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
    <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="edit" />{{ __('account::profile.heading') }}</h3>

    @if ($canPhoto)
        <div class="flex flex-wrap items-center gap-2">
            <x-wirechat::label class="flex flex-col gap-1">
                <span class="flex items-center gap-1"><x-wirechat::glyph name="photo" />{{ __('account::users.new_photo') }}</span>
                <x-wirechat::input type="file" wire:model="photo" accept=".jpg,.jpeg,.png,.webp" class="text-sm" />
            </x-wirechat::label>
            @if ($hasPhoto)
                <x-wirechat::button size="sm" icon="trash" wire:click="removePhoto" wire:loading.attr="disabled" wire:confirm="{{ __('account::users.remove_photo') }}?">{{ __('account::users.remove_photo') }}</x-wirechat::button>
            @endif
        </div>
        @error('photo') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
    @endif

    @foreach (['name' => __('app::auth.fields.name'), 'username' => __('account::profile.username'), 'email' => __('app::auth.fields.email'), 'city' => __('account::profile.city'), 'bio' => __('account::profile.bio'), 'interests' => __('account::profile.interests')] as $field => $label)
        <x-wirechat::label wire:key="card-{{ $field }}" class="flex flex-col gap-1">
            {{ $label }}
            <x-wirechat::input type="text" wire:model="card.{{ $field }}" maxlength="500" autocomplete="off"
                class="rounded-lg border border-zinc-200 bg-white px-2 py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
        </x-wirechat::label>
        @error('card.'.$field) <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
        @error('details.'.$field) <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
    @endforeach

    @foreach (['occupation' => $occupations, 'country_code' => $countries, 'timezone' => $zones] as $field => $choices)
        <x-wirechat::label wire:key="card-{{ $field }}" class="flex flex-col gap-1">
            {{ __('account::profile.'.$field) }}
            <x-wirechat::select wire:model="card.{{ $field }}" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                <option value=""></option>
                @foreach ($choices as $choice)
                    <option value="{{ $choice['value'] }}">{{ $choice['label'] }}</option>
                @endforeach
            </x-wirechat::select>
        </x-wirechat::label>
    @endforeach
    <x-wirechat::label class="flex flex-col gap-1">
        {{ __('account::profile.locale') }}
        <x-wirechat::select wire:model="card.locale" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
            <option value=""></option>
            @foreach ($locales as $code => $language)
                <option value="{{ $code }}">{{ $language }}</option>
            @endforeach
        </x-wirechat::select>
    </x-wirechat::label>

    @include('app::admin.field', ['name' => 'tags', 'label' => __('account::usercard.tags'), 'long' => false])
    @include('app::admin.field', ['name' => 'notes', 'label' => __('account::restrictions.note'), 'long' => true])
    <x-wirechat::button type="submit" size="sm" icon="check" class="self-start" wire:loading.attr="disabled">{{ __('account::usercard.save') }}</x-wirechat::button>
</form>
