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
    private const array STEPS = [[RestrictionType::Warning->value, null], [RestrictionType::Temporary->value, '1d'], [RestrictionType::Temporary->value, '7d'], [RestrictionType::Temporary->value, '30d'], [RestrictionType::Permanent->value, null]];

    /** @return array{string, ?string} type and duration */
    public static function next(User $user): array
    {
        $count = Restriction::query()->where('subject_type', 'user')->where('subject_id', $user->getKey())
            ->scopes(['counted'])->where('created_at', '>', now()->subDays((int) app(Settings::class)->get('moderation.violation_days', 180)))
            ->whereNotIn('type', [RestrictionType::Password->value, RestrictionType::Email->value])->count();

        return self::STEPS[min($count, count(self::STEPS) - 1)];
    }
}
