@if ($twoFactorOn ?? false)
    <x-wirechat::link :href="route('two-factor')" class="wc-settings-row">
        <span class="inline-flex size-8 shrink-0 items-center justify-center">
            <x-wirechat::glyph name="shield" bare class="size-5" />
        </span>
        {{ __('account::settings.two_factor.title') }}
    </x-wirechat::link>
@endif
<x-wirechat::link :href="route('account.requests')" class="wc-settings-row">
    <span class="inline-flex size-8 shrink-0 items-center justify-center">
        <x-wirechat::settings-icon name="person" />
    </span>
    {{ __('account::removal.my_data') }}
</x-wirechat::link>
<form method="POST" action="{{ route('logout') }}" data-wc-sign-out>
    @csrf
    <x-wirechat::button variant="plain" type="submit" dusk="logout" class="wc-settings-row text-red-600 dark:text-red-400">
        <span class="inline-flex size-8 shrink-0 items-center justify-center">
            <x-wirechat::settings-icon name="logout" />
        </span>
        {{ __('app::auth.logout') }}
    </x-wirechat::button>
</form>
@isset ($appVersion)
    <p class="px-4 py-3 text-center text-sm text-zinc-500 dark:text-zinc-400" dir="auto" dusk="settings-app-version">
        {{ __('account::android.installed', ['version' => $appVersion, 'code' => $appCode]) }}
    </p>
@endisset
