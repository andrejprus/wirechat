@isset ($appVersion)
    <p class="px-4 pt-4 text-center text-sm text-zinc-500 dark:text-zinc-400" dir="auto" dusk="settings-app-version">
        {{ __('account::android.installed', ['version' => $appVersion, 'code' => $appCode]) }}
    </p>
@endisset
@include('app::deployed-version', ['spacing' => 'px-4 pt-4'])
