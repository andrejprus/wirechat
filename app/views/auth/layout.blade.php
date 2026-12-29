<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    @include('app::layouts.app-shell')
    <meta name="referrer" content="same-origin">
    <title>{{ $title }} - {{ config('app.name') }}</title>
    <link rel="icon" href="{{ $brandIcon ?? '/brand/favicon.svg?v=2' }}">

    <x-wirechat::appearance-script />

    @vite(['resources/css/app.scss', 'resources/js/auth.ts'])
    @wirechatStyles(panel: 'chats')
</head>
<body class="bg-zinc-50 font-sans text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-100">
    @include('app::banner')
    <main data-app-auth class="flex min-h-dvh items-center justify-center px-4 py-8">
        <div class="w-full max-w-sm">
            @if ($brandLogo)
                <img src="{{ $brandLogo }}" alt="" width="56" height="56" class="mx-auto mb-3 size-14">
            @else
                <img src="/brand/logo.svg?v=2" alt="" width="56" height="56" class="mx-auto mb-3 size-14 dark:hidden">
                <img src="/brand/logo-dark.svg?v=2" alt="" width="56" height="56" class="mx-auto mb-3 hidden size-14 dark:block">
            @endif
            <p class="mb-6 text-center text-sm font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                {{ config('app.name') }}
            </p>

            <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-700 dark:bg-zinc-800">
                <h1 class="text-2xl font-semibold">{{ $title }}</h1>

                @if (session('status'))
                    <p role="status" class="mt-4 flex items-start gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">
                        @include('app::auth.icon', ['name' => 'check-circle'])
                        <span>{{ session('status') }}</span>
                    </p>
                @endif

                @if ($lock)
                    <x-wirechat::field-error class="mt-4" data-lock-seconds="{{ $lock['seconds'] }}" data-lock-done="{{ __('app::auth.errors.unlocked') }}">
                        {{ $lock['before'] }}<span class="tabular-nums" data-lock-clock aria-hidden="true">{{ $lock['clock'] }}</span><span class="sr-only">{{ $lock['clock'] }}</span>{{ $lock['after'] }}
                    </x-wirechat::field-error>
                @else
                    @error('throttle')
                        <x-wirechat::field-error class="mt-4">{{ $message }}</x-wirechat::field-error>
                    @enderror
                @endif

                @yield('form')
            </div>

            <div class="mt-6 space-y-2 text-center text-sm text-zinc-500 dark:text-zinc-400">
                @yield('links')
            </div>

            <div class="mt-6">
                @include('app::auth.locale')
            </div>

            @include('app::deployed-version', ['spacing' => 'mt-4'])
        </div>
    </main>
</body>
</html>
