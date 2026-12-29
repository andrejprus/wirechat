<?php

namespace App\Moderation;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Services\Account\ProfileDetails;
use Illuminate\Notifications\Notification;

/** The language of the account, for what is written to it outside its own requests. */
class RecipientLocale
{
    /** The one last used, else the one of the profile, else English. */
    public static function of(User $user): string
    {
        $used = $user->getAttribute('last_locale');

        if (is_string($used) && isset(SetLocale::LOCALES[$used])) {
            return $used;
        }

        $locale = ProfileDetails::available() ? $user->profile()->toBase()->value('locale') : null;

        return is_string($locale) && isset(SetLocale::LOCALES[$locale]) ? $locale : 'en';
    }

    /** In the recipient's language. A mail server that is down never undoes the action it tells about. */
    public static function send(User $user, Notification $notice): void
    {
        rescue(static fn () => $user->notify($notice->locale(self::of($user))));
    }

    /** Written without model events: nothing else about the account changes. */
    public static function remember(User $user, string $locale): void
    {
        if (isset(SetLocale::LOCALES[$locale]) && $user->getAttribute('last_locale') !== $locale) {
            rescue(static fn () => User::query()->whereKey($user->getKey())->toBase()->update(['last_locale' => $locale]));
        }
    }
}
