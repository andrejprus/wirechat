<x-wirechat::settings-page :title="__('account::devices.title')" :title-id="'wc-title-'.$this->getId()"
    heading-dusk="settings-devices-heading">
    <div class="wc-settings-body space-y-4">
        <fieldset class="min-w-0">
            <legend class="wc-settings-label">{{ __('account::devices.devices') }}</legend>
            <ul class="wc-settings-group divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($devices as $device)
                    <li class="space-y-2 p-4" wire:key="device-{{ $device['key'] }}" dusk="device-{{ $device['key'] }}">
                        <p class="font-medium break-words">{{ $device['title'] }}</p>
                        <p class="text-xs text-zinc-600 dark:text-zinc-400">
                            @if ($device['current'])
                                {{ __('account::devices.this') }} ·
                            @endif
                            @if ($device['remembered'])
                                {{ __('account::devices.remembered') }} ·
                            @endif
                            {{ __('account::devices.active', ['time' => $device['time']]) }}
                            @if ($device['ip'])
                                · <span dir="ltr">{{ $device['ip'] }}</span>
                            @endif
                            @if ($device['place'])
                                · {{ $device['place'] }}
                            @endif
                        </p>
                        @if ($device['device'] && $editing === $device['id'])
                            <form wire:submit="rename" class="space-y-2">
                                <x-wirechat::label for="device-name-{{ $this->getId() }}" class="sr-only">{{ __('account::devices.name') }}</x-wirechat::label>
                                <x-wirechat::input type="text" id="device-name-{{ $this->getId() }}" wire:model="name" maxlength="60" dusk="device-name"
                                    class="wc-input w-full rounded-lg border border-zinc-200 bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:text-white" />
                                @error('name')
                                    <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                                @enderror
                                <x-wirechat::button variant="secondary" type="submit" wire:loading.attr="disabled" icon="check">{{ __('account::devices.save') }}</x-wirechat::button>
                            </form>
                        @else
                            <div class="flex flex-wrap gap-2">
                                @if ($device['device'])
                                    <x-wirechat::button variant="secondary" wire:click="edit({{ $device['id'] }})" wire:loading.attr="disabled" dusk="rename-{{ $device['key'] }}" icon="edit">
                                        {{ __('account::devices.rename') }}
                                    </x-wirechat::button>
                                @endif
                                @if (! $device['current'])
                                    <x-wirechat::button variant="secondary" wire:click="{{ $device['device'] ? 'end' : 'endSession' }}({{ $device['id'] }})"
                                        data-wc-danger wire:confirm="{{ __('account::devices.end_confirm') }}" wire:loading.attr="disabled" dusk="end-{{ $device['key'] }}" icon="logout"
                                        class="!text-red-700 dark:!text-red-400">
                                        {{ __('account::devices.end') }}
                                    </x-wirechat::button>
                                @endif
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($idleDays && $maxDays)
                <p class="mt-2 text-xs text-zinc-600 dark:text-zinc-400">{{ __('account::devices.auto_end', ['idle' => $idleDays, 'max' => $maxDays]) }}</p>
            @endif
        </fieldset>

        <x-wirechat::button variant="secondary" wire:click="endOthers" data-wc-danger wire:confirm="{{ __('account::devices.end_others_confirm') }}"
            wire:loading.attr="disabled" dusk="end-other-devices" icon="logout" class="!text-red-700 dark:!text-red-400">
            {{ __('account::devices.end_others') }}
        </x-wirechat::button>

        <fieldset class="min-w-0">
            <legend class="wc-settings-label">{{ __('account::signins.recent') }}</legend>
            <ul class="wc-settings-group divide-y divide-zinc-100 dark:divide-zinc-800" dusk="recent-sign-ins">
                @forelse ($signIns as $signIn)
                    <li class="p-4" wire:key="sign-in-{{ $signIn['id'] }}">
                        <p class="font-medium break-words">{{ $signIn['title'] }}</p>
                        <p class="text-xs text-zinc-600 dark:text-zinc-400">
                            {{ $signIn['time'] }}
                            @if ($signIn['ip'])
                                · <span dir="ltr">{{ $signIn['ip'] }}</span>
                            @endif
                            @if ($signIn['place'])
                                · {{ $signIn['place'] }}
                            @endif
                        </p>
                    </li>
                @empty
                    <li><x-wirechat::empty-state icon="lock" compact :title="__('account::signins.none')" /></li>
                @endforelse
            </ul>
        </fieldset>

        <fieldset class="min-w-0">
            <legend class="wc-settings-label">{{ __('account::devices.password') }}</legend>
            <form wire:submit="changePassword" class="wc-settings-group space-y-3 p-4">
                <x-wirechat::label class="flex flex-col gap-1 text-sm">
                    {{ __('account::devices.current_password') }}
                    <x-wirechat::input type="password" wire:model="currentPassword" required autocomplete="current-password" dusk="current-password"
                        class="wc-input w-full rounded-lg border border-zinc-200 bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:text-white" />
                </x-wirechat::label>
                @error('currentPassword')
                    <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                @enderror
                <x-wirechat::label class="flex flex-col gap-1 text-sm">
                    {{ __('account::devices.new_password') }}
                    <x-wirechat::input type="password" wire:model="password" required autocomplete="new-password" maxlength="72" dusk="new-password"
                        class="wc-input w-full rounded-lg border border-zinc-200 bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:text-white" />
                </x-wirechat::label>
                @error('password')
                    <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                @enderror
                <x-wirechat::label class="flex flex-col gap-1 text-sm">
                    {{ __('account::devices.repeat_password') }}
                    <x-wirechat::input type="password" wire:model="password_confirmation" required autocomplete="new-password" maxlength="72" dusk="repeat-password"
                        class="wc-input w-full rounded-lg border border-zinc-200 bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:text-white" />
                </x-wirechat::label>
                <x-wirechat::button variant="secondary" type="submit" wire:loading.attr="disabled" dusk="change-password" icon="check">
                    {{ __('account::devices.change_password') }}
                </x-wirechat::button>
            </form>
        </fieldset>
    </div>
</x-wirechat::settings-page>
