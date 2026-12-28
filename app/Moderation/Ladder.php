<?php

namespace App\Moderation;

use App\Models\User;
use App\Services\Admin\Settings;

/**
 * Warning, one day, seven, thirty, then for good. A violation stops counting
 * after half a year; a lifted case never counts.
 */
class Ladder
{
    private const array STEPS = [['warning', null], ['temporary', '1d'], ['temporary', '7d'], ['temporary', '30d'], ['permanent', null]];

    /** @return array{string, ?string} type and duration */
    public static function next(User $user): array
    {
        $count = Restriction::query()->where('subject_type', 'user')->where('subject_id', $user->getKey())
            ->where(static fn ($counted) => $counted->whereNull('lifted_at')->orWhere('superseded', true))->where('created_at', '>', now()->subDays((int) app(Settings::class)->get('moderation.violation_days', 180)))
            ->whereNotIn('type', ['password', 'email'])->count();

        return self::STEPS[min($count, count(self::STEPS) - 1)];
    }
}
