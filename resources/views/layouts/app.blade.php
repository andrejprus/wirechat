<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-wirechat-appearance wire:transition.navigate>
<head>
    <meta charset="utf-8">
    @unless ($wirechatHasViewport ?? false)
        <meta name="viewport" content="width=device-width, initial-scale=1">
    @endunless
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $documentTitle }}</title>

    @include('wirechat::livewire.scripts')

    {{--Set up Favicon--}}
    @if($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}" />
    @endif

    <!-- Fonts -->
    <link href="{{ asset('vendor/wirechat/fonts/figtree.css') }}" rel="stylesheet" />
    <!-- Scripts -->


    @vite(array_filter([config('wirechat.stylesheet', 'resources/css/app.css'), config('wirechat.javascript', 'resources/js/app.js')]))
    @livewireStyles
    @wirechatStyles(panel: $panel)
    {{-- A host adds its own tags here, such as a web app manifest. --}}
    @stack('wirechat-head')
</head>

<body  x-data x-cloak class="font-sans antialiased">
    {{-- A host adds a notice above the page here. --}}
    @stack('wirechat-banner')
    <div class="min-h-dvh bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)]">

        <!-- Page Content -->
        <main data-wc-page class="relative h-dvh">
             @yield('content',$slot??null)
        </main>

        {{-- Laid over the page while wire:navigate fetches the next one. --}}
        <template data-wc-cover="chat">
            <x-wirechat::skeleton-cover shape="chat" data-wc-page-cover class="absolute inset-0 z-40" />
        </template>
        <template data-wc-cover="page">
            <x-wirechat::skeleton-cover shape="page" :count="5" data-wc-page-cover class="absolute inset-0 z-40" />
        </template>

    </div>

    @livewireScripts
    @wirechatAssets(panel: $panel)

</body>

</html>
