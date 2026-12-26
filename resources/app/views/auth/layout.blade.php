<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="same-origin">
    <title>{{ $title }} - {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="/brand/favicon.svg">

    <script>
        (() => {
            const query = window.matchMedia('(prefers-color-scheme: dark)');
            const apply = () => document.documentElement.classList.toggle('dark', query.matches);
            apply();
            query.addEventListener('change', apply);
        })();
    </script>

    @vite(['resources/css/application.scss'])
    @wirechatStyles(panel: 'test')
</head>
<body class="bg-zinc-50 font-sans text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-100">
    <main class="flex min-h-dvh items-center justify-center px-4 py-8">
        <div class="w-full max-w-sm">
            <img src="/brand/logo.svg" alt="" width="56" height="56" class="mx-auto mb-3 size-14 dark:hidden">
            <img src="/brand/logo-dark.svg" alt="" width="56" height="56" class="mx-auto mb-3 hidden size-14 dark:block">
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

                @error('throttle')
                    <p role="alert" class="mt-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
                        @include('app::auth.icon', ['name' => 'clock'])
                        <span>{{ $message }}</span>
                    </p>
                @enderror

                @yield('form')
            </div>

            <div class="mt-6 space-y-2 text-center text-sm text-zinc-500 dark:text-zinc-400">
                @yield('links')
            </div>

            <div class="mt-6">
                @include('app::auth.locale')
            </div>
        </div>
    </main>
    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            const input = document.getElementById(button.getAttribute('aria-controls'));
            button.hidden = false;
            button.addEventListener('click', () => {
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(show));
            });
            // Never submit or keep a revealed password as plain text.
            input.form.addEventListener('submit', () => { input.type = 'password'; });
        });
    </script>
</body>
</html>
