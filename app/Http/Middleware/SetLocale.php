<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Moderation\RecipientLocale;
use App\Services\Account\ProfileDetails;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolve the visitor's preference or a supported language for the configured locale.
 */
class SetLocale
{
    /** Option labels in the language being selected, independent of the current translation. */
    public const array LOCALES = [
        'id' => '🇮🇩 Bahasa Indonesia',
        'cs' => '🇨🇿 Čeština',
        'da' => '🇩🇰 Dansk',
        'de' => '🇩🇪 Deutsch',
        'en' => '🇬🇧 English',
        'es' => '🇪🇸 Español',
        'fr' => '🇫🇷 Français',
        'it' => '🇮🇹 Italiano',
        'lv' => '🇱🇻 Latviešu',
        'lt' => '🇱🇹 Lietuvių',
        'hu' => '🇭🇺 Magyar',
        'nl' => '🇳🇱 Nederlands',
        'pl' => '🇵🇱 Polski',
        'pt' => '🇵🇹 Português',
        'ro' => '🇷🇴 Română',
        'sk' => '🇸🇰 Slovenčina',
        'fi' => '🇫🇮 Suomi',
        'sv' => '🇸🇪 Svenska',
        'vi' => '🇻🇳 Tiếng Việt',
        'tr' => '🇹🇷 Türkçe',
        'ru' => '🇷🇺 Русский',
        'uk' => '🇺🇦 Українська',
        'hi' => '🇮🇳 हिन्दी',
        'zh' => '🇨🇳 简体中文',
        'ja' => '🇯🇵 日本語',
        'ko' => '🇰🇷 한국어',
    ];

    public const string KEY = 'locale';

    /** A language picked in the Android app itself, which wins inside that app. Not encrypted: the app writes it. */
    public const string APP_COOKIE = 'wirechat_app_language';

    /** Set in the session by a pick made before signing in: it becomes the account's. */
    public const string PICKED = 'locale_picked';

    /** Tells a signed-in device which language the account has chosen, if any. */
    public const string HEADER = 'X-Wirechat-Language';

    public function handle(Request $request, Closure $next): Response
    {
        $chosen = $this->chosen($request);
        $app = $request->cookie(self::APP_COOKIE);
        $locale = is_string($app) && isset(self::LOCALES[$app]) ? $app : $chosen ?? $this->configured();
        if ($locale !== app()->getLocale()) {
            app()->setLocale($locale);
        }

        $response = $next($request);
        if ($request->user() instanceof User) {
            $response->headers->set(self::HEADER, $chosen ?? '');
        }

        return $response;
    }

    /**
     * The account's choice, so that it follows to every device; for a visitor the
     * one made on this device. The browser's Accept-Language has no say.
     */
    private function chosen(Request $request): ?string
    {
        // The cookie outlives the session, which ends at log out.
        $device = null;
        foreach ([$request->session()->get(self::KEY), $request->cookie(self::KEY)] as $locale) {
            if (is_string($locale) && isset(self::LOCALES[$locale])) {
                $device = $locale;
                break;
            }
        }

        $user = $request->user();
        if (! $user instanceof User) {
            return $device;
        }

        if ($request->session()->pull(self::PICKED) && $device !== null) {
            RecipientLocale::remember($user, $device);

            return $device;
        }

        // The one last picked while signed in, anywhere.
        $used = $user->getAttribute('last_locale');
        if (is_string($used) && isset(self::LOCALES[$used])) {
            return $used;
        }

        if ($device !== null) {
            return $device;
        }

        if (ProfileDetails::availableForDisplay($request)) {
            $preferred = $user->profile()->toBase()->value('locale');
            if (is_string($preferred) && isset(self::LOCALES[$preferred])) {
                return $preferred;
            }
        }

        return null;
    }

    private function configured(): string
    {
        // Only configuration may contain regional variants such as pt_BR or fr-CA.
        foreach ([app()->getLocale(), app()->getFallbackLocale()] as $locale) {
            $language = strtolower(explode('-', str_replace('_', '-', $locale), 2)[0]);
            if (isset(self::LOCALES[$language])) {
                return $language;
            }
        }

        return 'en';
    }
}
