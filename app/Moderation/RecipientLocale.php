<?php

namespace App\Moderation;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Services\Account\ProfileDetails;

/** The language of the account, for what is written to it outside its own requests. */
class RecipientLocale
{
    public static function of(User $user): string
    {
        $locale = ProfileDetails::available() ? $user->profile()->toBase()->value('locale') : null;

        return is_string($locale) && isset(SetLocale::LOCALES[$locale]) ? $locale : 'en';
    }
}
