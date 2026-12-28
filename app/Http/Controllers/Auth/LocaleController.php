<?php

namespace App\Http\Controllers\Auth;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Moderation\RecipientLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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
        }

        return back()->withCookie(cookie()->forever(SetLocale::KEY, $locale));
    }
}
