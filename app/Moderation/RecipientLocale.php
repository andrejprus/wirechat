<?php

namespace App\Moderation;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Services\Account\ProfileDetails;
use Closure;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;

use function Illuminate\Support\defer;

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

    /** True while many records are handled at once. */
    private static bool $later = false;

    /** In the recipient's language. A mail server that is down never undoes the action it tells about. */
    public static function send(User $user, Notification $notice): void
    {
        rescue(static function () use ($user, $notice): void {
            $notice->locale(self::of($user));

            if (! self::$later) {
                $user->notify($notice);

                return;
            }

            $recipient = clone $user;

            // After the commit, so a change that is undone tells nobody, and also when a later record fails.
            DB::afterCommit(static fn () => defer(static function () use ($recipient, $notice): void {
                if (function_exists('set_time_limit')) {
                    set_time_limit(60);
                }

                rescue(static fn () => $recipient->notify($notice));
            }, always: true));
        });
    }

    /**
     * Runs work on many records with its letters held back until the answer has
     * gone: sent one by one inside the request, hundreds of them would outlast it.
     */
    public static function sendingLater(Closure $work): void
    {
        $before = self::$later;
        self::$later = true;

        try {
            $work();
        } finally {
            self::$later = $before;
        }
    }

    /** Written without model events: nothing else about the account changes. */
    public static function remember(User $user, string $locale): void
    {
        if (isset(SetLocale::LOCALES[$locale]) && $user->getAttribute('last_locale') !== $locale) {
            rescue(static fn () => User::query()->whereKey($user->getKey())->toBase()->update(['last_locale' => $locale]));
        }
    }
}
