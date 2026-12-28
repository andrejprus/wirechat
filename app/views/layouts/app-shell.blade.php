{{-- Installable on a phone: full screen from the home screen, content clear of the notch and the keyboard. --}}
{{-- A page that sets `zoomable`, such as the administration, can be pinched to zoom. --}}
<meta name="viewport" content="width=device-width, initial-scale=1{{ ($zoomable ?? false) ? '' : ', minimum-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover, interactive-widget=resizes-content' }}">
<meta name="wirechat-app">
<meta name="wirechat-notification-icon" content="/brand/icon-192.png?v=2">
<meta name="wirechat-notification-badge" content="/brand/badge-96.png?v=2">
<link rel="manifest" href="{{ $manifestUrl }}">
<link rel="apple-touch-icon" href="{{ $touchIcon }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="theme-color" media="(prefers-color-scheme: light)" content="#ffffff">
<meta name="theme-color" media="(prefers-color-scheme: dark)" content="#18181b">
