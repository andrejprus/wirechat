@if ($signInAlerts || $passwordDue)
    <div class="pointer-events-none fixed inset-x-2 top-2 z-50 mx-auto flex max-h-[70dvh] max-w-md flex-col gap-2 overflow-y-auto">
        @foreach ($signInAlerts as $alert)
            <section role="alert" wire:key="sign-in-alert-{{ $alert['id'] }}" dusk="sign-in-alert-{{ $alert['id'] }}" class="wc-fade-in pointer-events-auto rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 shadow-lg wrap-anywhere dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100">
                <h2 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="shield" />{{ __('account::signins.heading') }}@if ($moreAlerts)<span class="ms-auto tabular-nums" dusk="sign-in-more">+{{ $moreAlerts }}</span>@endif</h2>
                <p class="mt-1">{{ $alert['label'] }}@if ($alert['ip']) · <span dir="ltr">{{ $alert['ip'] }}</span>@endif · {{ $alert['time'] }}</p>
                <div class="mt-2 flex flex-wrap justify-end gap-2">
                    @if (! $mayConfirm)
                        <x-wirechat::button variant="secondary" size="sm" wire:click="hide({{ $alert['id'] }})" wire:loading.attr="disabled" wire:target="confirm,reject,hide,close" dusk="sign-in-hide-{{ $alert['id'] }}" icon="x">{{ __('account::announcements.close') }}</x-wirechat::button>
                    @endif
                    @if ($mayConfirm)
                        <x-wirechat::button variant="secondary" size="sm" wire:click="confirm({{ $alert['id'] }})" wire:loading.attr="disabled" wire:target="confirm,reject,hide,close" dusk="sign-in-mine-{{ $alert['id'] }}" icon="check">{{ __('account::signins.mine') }}</x-wirechat::button>
                    @endif
                    <x-wirechat::button variant="danger" size="sm" wire:click="reject({{ $alert['id'] }})" wire:loading.attr="disabled" wire:target="confirm,reject,hide,close" dusk="sign-in-not-mine-{{ $alert['id'] }}" icon="logout">{{ __('account::signins.not_me') }}</x-wirechat::button>
                </div>
            </section>
        @endforeach

        @if ($passwordDue)
            <section x-data role="alert" wire:key="sign-in-password" dusk="sign-in-password" class="pointer-events-auto rounded-xl border border-red-300 bg-red-50 p-3 text-sm text-red-900 shadow-lg wrap-anywhere dark:border-red-800 dark:bg-red-950 dark:text-red-100">
                <p class="font-semibold">{{ __('account::signins.ended') }}</p>
                <div class="mt-2 flex flex-wrap justify-end gap-2">
                    <x-wirechat::button variant="secondary" size="sm" wire:click="close" wire:loading.attr="disabled" wire:target="confirm,reject,hide,close" dusk="sign-in-password-close" icon="x">{{ __('account::announcements.close') }}</x-wirechat::button>
                    <div x-on:click="$root.hidden = true">
                        <x-wirechat::actions.open-chats-drawer component="app.settings.devices" :panel="$alertPanel" :with-list="true">
                            <x-wirechat::button variant="primary" size="sm" dusk="sign-in-change-password" data-wc-opens="app.settings.devices" icon="lock">{{ __('account::devices.password') }}</x-wirechat::button>
                        </x-wirechat::actions.open-chats-drawer>
                    </div>
                </div>
            </section>
        @endif
    </div>
@endif
