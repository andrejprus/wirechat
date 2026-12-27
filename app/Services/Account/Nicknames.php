<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

/**
 * Every account has a unique nickname, so that two people with the same name can
 * be told apart. It is made from the name, never from the e-mail address, and the
 * owner can change it in the profile settings.
 */
final class Nicknames
{
    /** Gives the account a nickname unless it has one already. */
    public static function assign(User $user): void
    {
        // A subclass kept in a table of its own has no profile here.
        if ($user->getTable() !== (new User)->getTable() || ! ProfileDetails::available()) {
            return;
        }

        $profile = $user->profile()->firstOrNew();
        if (filled($profile->username)) {
            return;
        }

        $base = self::base((string) $user->name);
        for ($number = 1; ; $number++) {
            // After many equal names the account id settles it at once.
            $suffix = match (true) {
                $number === 1 => '',
                $number <= 50 => '.'.$number,
                default => '.'.$user->getKey().'-'.($number - 50),
            };
            $profile->username = $base.$suffix;

            if ($user->profile()->getRelated()->newQuery()->where('username', $profile->username)->exists()) {
                continue;
            }

            try {
                $profile->save();
            } catch (UniqueConstraintViolationException $taken) {
                // Somebody else took it meanwhile. An own profile made meanwhile is used.
                $own = $user->profile()->first();
                if ($own !== null) {
                    if (filled($own->username)) {
                        return;
                    }
                    $profile = $own;
                }

                continue;
            }

            $user->unsetRelation('profile');

            return;
        }
    }

    /** Fits the rule of ProfileDetails: 3 to 64 of a-z, 0-9, dot, dash and underscore. */
    public static function base(string $name): string
    {
        $base = trim((string) preg_replace('/[^a-z0-9]+/', '.', Str::lower(Str::ascii($name))), '.');
        $base = rtrim(substr($base, 0, 40), '.');

        // Also a name in a script that has no Latin letters.
        return strlen($base) >= 3 ? $base : rtrim('user.'.$base, '.');
    }
}
