<?php

namespace App\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/** Who has a case open, so two administrators do not decide it at once. */
class Editing
{
    /** Notes that this account has it open. @return string|null the name of another one who does */
    public static function open(string $subject, User $administrator): ?string
    {
        $key = 'editing:'.$subject;
        $other = Cache::get($key);
        $taken = is_array($other) && $other['id'] !== $administrator->getKey();

        // The first one keeps the mark until leaving it for a few minutes.
        if (! $taken) {
            Cache::put($key, ['id' => $administrator->getKey(), 'name' => Person::name($administrator)], now()->addMinutes(5));
        }

        return $taken ? $other['name'] : null;
    }
}
