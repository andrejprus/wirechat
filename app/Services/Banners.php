<?php

namespace App\Services;

use App\Models\User;
use App\Moderation\Announcement;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The announcements a signed-in account should see on the page. Read from the
 * cache: with none running, no page runs a query for them.
 */
class Banners
{
    private const string CACHE = 'announcement-banners';

    /** @return list<Announcement> */
    public function for(User $user): array
    {
        $shown = [];

        foreach ($this->running() as $announcement) {
            if (($announcement->starts_at !== null && $announcement->starts_at->isFuture()) || ($announcement->ends_at !== null && $announcement->ends_at->isPast())) {
                continue;
            }

            $wanted = Cache::remember("announcement:{$announcement->id}:{$user->getKey()}", 600, static fn (): bool => $announcement->audienceQuery()->whereKey($user->getKey())->exists()
                && ! DB::table('announcement_reads')->where('announcement_id', $announcement->id)->where('user_id', $user->getKey())->exists());

            if ($wanted) {
                $shown[] = $announcement;
            }
        }

        return $shown;
    }

    public function read(User $user, Announcement $announcement): void
    {
        DB::table('announcement_reads')->insertOrIgnore(['announcement_id' => $announcement->id, 'user_id' => $user->getKey(), 'read_at' => now()]);
        Cache::forget("announcement:{$announcement->id}:{$user->getKey()}");
    }

    public function changed(): void
    {
        Cache::forget(self::CACHE);
    }

    /** @return list<Announcement> sent, shown as a banner and not yet over */
    private function running(): array
    {
        return rescue(static function (): array {
            $rows = Cache::get(self::CACHE);

            if ($rows === null) {
                if (! Schema::hasTable('announcements')) {
                    return [];
                }

                $rows = Announcement::query()->whereNotNull('sent_at')->where(static fn ($ends) => $ends->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                    ->orderByDesc('importance')->latest('id')->limit(5)->get()->filter(static fn (Announcement $one): bool => in_array('banner', $one->channels, true))
                    ->map(static fn (Announcement $one): array => $one->getAttributes())->values()->all();
                Cache::forever(self::CACHE, $rows);
            }

            return array_map(static fn (array $attributes): Announcement => (new Announcement)->newFromBuilder($attributes), $rows);
        }, [], false);
    }
}
