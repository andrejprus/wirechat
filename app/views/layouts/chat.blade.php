{{-- The chat pages: the package layout, installable as an app. --}}
@push('wirechat-head')
    @include('app::layouts.app-shell')
@endpush

@push('wirechat-banner')
    @include('app::banner')
    @include('app::sign-in-alerts')
@endpush

@include('wirechat::layouts.app', ['wirechatHasViewport' => true])
