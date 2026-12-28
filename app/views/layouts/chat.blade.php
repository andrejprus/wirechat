@push('wirechat-head')
    @include('app::layouts.app-shell')
@endpush

@push('wirechat-banner')
    @include('app::banner')
    <livewire:app.sign-in-alerts />
@endpush

@include('wirechat::layouts.app', ['wirechatHasViewport' => true])
