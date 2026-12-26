@include('wirechat-package::livewire.chats.settings.index', [
    'profileEditor' => auth()->user() instanceof \App\Models\User && auth()->user()->hasVerifiedEmail() ? 'app.settings.profile' : null,
    'profileKeywords' => __('app::auth.fields.name').' '.__('app::auth.photo.label'),
    'profileSubtitle' => auth()->user()?->email ?? $profileSubtitle,
    'preferencesView' => 'app::settings.preferences',
    'footerView' => 'app::settings.logout',
])
