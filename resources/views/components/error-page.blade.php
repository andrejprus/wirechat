{{-- A whole document for an HTTP error. It needs no session, database, Livewire or Alpine to be read. --}}
@props(['status'])
<!DOCTYPE html>
<html lang="{{ $language }}" data-wirechat-appearance>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $documentTitle }}</title>
    <x-wirechat::appearance-script />
    {{ $styles }}
</head>
<body class="bg-zinc-50 font-sans text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-100">
    <main data-wc-wallpaper class="wc-error-screen">
        <x-wirechat::error-state :icon="$icon" :title="$title" :text="$text" :code="$status" class="wc-error-card wc-fade-in">
            @if ($primary === 'login')
                <x-wirechat::link :href="$loginUrl" icon="login" class="wc-error-action wc-error-action-primary wc-gradient">{{ __('wirechat::errors.actions.sign_in') }}</x-wirechat::link>
            @elseif ($primary === 'retry')
                <x-wirechat::link :href="$retryUrl" icon="reset" class="wc-error-action wc-error-action-primary wc-gradient">{{ $retryLabel }}</x-wirechat::link>
            @endif
            @if ($homeUrl !== null)
                <x-wirechat::link :href="$homeUrl" icon="chat" @class(['wc-error-action', 'wc-error-action-primary wc-gradient' => $primary === 'home', 'wc-gradient-neutral' => $primary !== 'home'])>{{ __('wirechat::errors.invite_inactive_home') }}</x-wirechat::link>
            @endif
            @if ($backUrl !== null)
                <x-wirechat::link :href="$backUrl" icon="previous" class="wc-error-action wc-gradient-neutral">{{ __('wirechat::errors.actions.back') }}</x-wirechat::link>
            @endif
            @if ($logoutUrl !== null)
                <form method="POST" action="{{ $logoutUrl }}" data-wc-sign-out class="contents">
                    @csrf
                    <x-wirechat::button type="submit" variant="plain" dusk="error-switch-account" class="wc-error-action wc-gradient-neutral">
                        <x-wirechat::glyph name="logout" />{{ __('wirechat::errors.actions.switch_account') }}
                    </x-wirechat::button>
                </form>
            @endif
        </x-wirechat::error-state>
    </main>
</body>
</html>
