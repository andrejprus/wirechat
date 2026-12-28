<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * Keeps uploads from filling the disk: free space that is always left, and how
 * much one account may add in a day and keep altogether. Each limit is off until
 * `wirechat.storage` sets it.
 */
final class StorageRoom
{
    /** Whether so many more bytes still leave the free space that is to stay. */
    public static function has(int $bytes = 0): bool
    {
        $floor = self::limit('min_free_mb');
        $free = $floor === 0 ? false : @disk_free_space(storage_path());

        return $free === false || $free - $bytes >= $floor;
    }

    /** Whether the account may add files of so many bytes now. */
    public static function allows(Model $account, int $bytes): bool
    {
        if (! self::has($bytes)) {
            return false;
        }

        $daily = self::daily();
        $total = self::limit('account_total_mb');

        return ($daily === 0 || (int) self::filesOf($account)->where('created_at', '>=', now()->subDay())->sum('meta->size') + $bytes <= $daily)
            && ($total === 0 || (int) self::filesOf($account)->sum('meta->size') + $bytes <= $total);
    }

    /** What one account may add in a day, in bytes; 0 when there is no such limit. */
    public static function daily(): int
    {
        return self::limit('account_daily_mb');
    }

    private static function limit(string $key): int
    {
        return max(0, (int) config('wirechat.storage.'.$key)) * 1024 * 1024;
    }

    /** @return Builder<covariant Model> */
    private static function filesOf(Model $account): Builder
    {
        $participants = Wirechat::participantModelClass()::query()->withoutGlobalScopes()
            ->where('participantable_type', $account->getMorphClass())
            ->where('participantable_id', $account->getKey())
            ->select('id');
        // A deleted message counts for as long as its file is stored.
        $messages = Wirechat::messageModelClass()::query()->withoutGlobalScopes()
            ->whereIn('participant_id', $participants)
            ->select('id');

        return Wirechat::attachmentModelClass()::query()
            ->where('attachable_type', Wirechat::messageModel()->getMorphClass())
            ->whereIn('attachable_id', $messages);
    }
}
