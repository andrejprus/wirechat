<div class="flex flex-col gap-4">
    <div class="flex flex-wrap items-center gap-3">
        <x-wirechat::button size="sm" icon="previous" wire:click="cancelRemoval">{{ __('account::restrictions.back') }}</x-wirechat::button>
        <x-wirechat::avatar :src="$avatar['src']" class="size-12" />
        <div class="min-w-0">
            <h2 class="font-semibold wrap-anywhere" dir="auto">{{ $name }}</h2>
            <p class="text-sm text-zinc-500 wrap-anywhere dark:text-zinc-400">{{ $email }}</p>
        </div>
    </div>

    <dl class="grid grid-cols-2 gap-2 text-sm sm:grid-cols-3">
        @foreach ($numbers as $label => $value)
            <div class="rounded-lg border border-zinc-200 p-2 dark:border-zinc-700">
                <dt class="text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                <dd class="font-semibold">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <form wire:submit="removeAccount" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
        <h3 class="font-semibold">{{ __('account::removal.title') }}</h3>
        <x-wirechat::label class="flex flex-col gap-1 text-sm">
            {{ __('account::removal.variant') }}
            <x-wirechat::select wire:model.live="variant" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                @foreach ($variants as $value)
                    <option value="{{ $value }}">{{ __('account::removal.variants.'.$value) }}</option>
                @endforeach
            </x-wirechat::select>
        </x-wirechat::label>
        <p class="text-sm" role="status">{{ __('account::removal.happens.'.$this->variant) }}</p>

        @include('app::admin.field', ['name' => 'transferTo', 'label' => __('account::removal.transfer_to'), 'long' => false, 'inputType' => 'email'])

        @if (! $keepsData)
            @if ($full)
                <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::removal.everything_goes') }}</p>
            @else
                <x-wirechat::label class="flex items-center gap-2 text-sm">
                    <x-wirechat::input type="checkbox" wire:model="deleteMessages" class="size-4 accent-primary-600" />
                    {{ __('account::removal.delete_messages') }}
                </x-wirechat::label>
                <x-wirechat::label class="flex items-center gap-2 text-sm">
                    <x-wirechat::input type="checkbox" wire:model="deleteFiles" class="size-4 accent-primary-600" />
                    {{ __('account::removal.delete_files') }}
                </x-wirechat::label>
            @endif
        @endif

        <x-wirechat::label class="flex items-center gap-2 text-sm">
            <x-wirechat::input type="checkbox" wire:model="notifyOwner" class="size-4 accent-primary-600" />
            {{ __('account::restrictions.notify') }}
        </x-wirechat::label>

        @include('app::admin.confirm')
        @include('app::admin.field', ['name' => 'confirmEmail', 'label' => __('account::removal.confirm_email'), 'long' => false])

        <x-wirechat::button type="submit" size="sm" icon="trash" class="self-start !text-red-700 dark:!text-red-400" wire:loading.attr="disabled"
            wire:confirm="{{ __('account::removal.confirm') }}">{{ __('account::removal.title') }}</x-wirechat::button>
    </form>
</div>
