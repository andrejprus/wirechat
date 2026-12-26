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
    /** The languages that can be chosen, under their own names. */
    public const array LOCALES = [
        'en' => 'English',
        'de' => 'Deutsch',
        'fr' => 'Français',
        'tr' => 'Türkçe',
        'ru' => 'Русский',
        'lt' => 'Lietuvių',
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
