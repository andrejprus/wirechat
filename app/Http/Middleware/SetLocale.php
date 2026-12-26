<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The language a visitor chose. Without a choice APP_LOCALE stays.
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

    public function handle(Request $request, Closure $next): Response
    {
        // The cookie outlives the session, which ends at log out.
        foreach ([$request->session()->get(self::KEY), $request->cookie(self::KEY)] as $locale) {
            if (is_string($locale) && array_key_exists($locale, self::LOCALES)) {
                app()->setLocale($locale);

                break;
            }
        }

        return $next($request);
    }
}
