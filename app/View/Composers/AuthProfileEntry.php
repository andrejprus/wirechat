<?php

namespace App\View\Composers;

use App\Models\User;
use App\Services\Admin\Settings;
use Illuminate\View\View;

/** What this application adds to the chat settings: the profile editor, preferences and logout. */
class AuthProfileEntry
{
    public function compose(View $view): void
    {
        $user = auth()->user();

        $view->with([
            'profileEditor' => $user instanceof User && $user->hasVerifiedEmail() ? 'app.settings.profile' : null,
            'profileKeywords' => __('app::auth.fields.name').' '.__('app::auth.photo.label'),
            'profileSubtitle' => $user->email ?? $view->getData()['profileSubtitle'] ?? null,
            'preferencesView' => 'app::settings.preferences',
            'footerView' => 'app::settings.logout',
            'twoFactorOn' => app(Settings::class)->get('security.two_factor', 'off') !== 'off',
        ]);
    }
}
