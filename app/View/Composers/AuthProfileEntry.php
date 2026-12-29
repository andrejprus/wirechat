<?php

namespace App\View\Composers;

use App\Admin\TwoFactorPolicy;
use App\Android\Release;
use App\Models\User;
use App\Services\Admin\Settings;
use Illuminate\View\View;

/** What this application adds to the chat settings: the profile editor, preferences and logout. */
class AuthProfileEntry
{
    public function compose(View $view): void
    {
        $user = auth()->user();

        // What this phone runs, not what the server offers. The build numbers an APK by its version without the dot.
        $appVersion = Release::installed(request()->userAgent());

        $view->with([
            'appVersion' => $appVersion,
            'appCode' => $appVersion === null ? null : (int) str_replace('.', '', $appVersion),
            'profileEditor' => $user instanceof User && $user->hasVerifiedEmail() ? 'app.settings.profile' : null,
            'profileKeywords' => __('app::auth.fields.name').' '.__('app::auth.photo.label'),
            'profileSubtitle' => $user->email ?? $view->getData()['profileSubtitle'] ?? null,
            'preferencesView' => 'app::settings.preferences',
            'footerView' => 'app::settings.logout',
            'footnoteView' => 'app::settings.version',
            'twoFactorOn' => TwoFactorPolicy::current(app(Settings::class)) !== TwoFactorPolicy::Off,
        ]);
    }
}
