<html>
<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link href="https://unpkg.com/tailwindcss@^2/dist/tailwind.min.css" rel="stylesheet">
    @livewireStyles
    @wirechatStyles
</head>
<body>
    {{ $slot }}

    @livewireScripts
    @wirechatAssets

</body>
</html>