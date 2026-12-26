<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-wirechat-appearance>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ \Wirechat\Wirechat\Facades\Wirechat::currentPanel()->getHeading() ?? config('app.name', 'Laravel') }}</title>

    @include('wirechat::livewire.scripts')

    {{--Set up Favicon--}}
    @if(\Wirechat\Wirechat\Facades\Wirechat::currentPanel()->hasFavicon())
        <link rel="icon" href="{{ \Wirechat\Wirechat\Facades\Wirechat::currentPanel()->getFavicon() }}" />
    @endif

    <!-- Fonts -->
    <link href="{{ asset('vendor/wirechat/fonts/figtree.css') }}" rel="stylesheet" />
    <!-- Scripts -->


    @vite([config('wirechat.stylesheet', 'resources/css/app.css'), 'resources/js/app.js'])
    @livewireStyles
    @wirechatStyles(panel: $panel)
</head>

<body  x-data x-cloak class="font-sans antialiased">
    <div class="min-h-screen bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)]">

        <!-- Page Content -->
        <main class="h-[calc(100vh_-_0.0rem)]">
             @yield('content',$slot??null)
        </main>

    </div>

    @livewireScripts
    @wirechatAssets(panel: $panel)

</body>

</html>
