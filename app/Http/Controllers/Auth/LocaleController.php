<?php

namespace App\Http\Controllers\Auth;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Moderation\RecipientLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Wirechat\Wirechat\Support\Toast;

class LocaleController
{
    public function update(Request $request): RedirectResponse
    {
        $locale = $request->validate([
            SetLocale::KEY => ['required', 'string', Rule::in(array_keys(SetLocale::LOCALES))],
        ])[SetLocale::KEY];

        $request->session()->put(SetLocale::KEY, $locale);

        if (($user = $request->user()) instanceof User) {
            RecipientLocale::remember($user, $locale);
        } else {
            $request->session()->put(SetLocale::PICKED, true);
        }

        Toast::flash(__('wirechat::toasts.language_saved', [], $locale));

        $response = back()->withCookie(cookie()->forever(SetLocale::KEY, $locale));
        // Inside the Android app with a language of its own, this pick replaces it.
        if ($request->cookie(SetLocale::APP_COOKIE) !== null) {
            $response->withCookie(cookie()->forever(SetLocale::APP_COOKIE, $locale));
        }

        return $response;
    }
}
