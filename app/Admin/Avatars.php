<?php

namespace App\Admin;

use App\Models\User;
use App\Services\Account\ProfilePhoto;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Models\Group;

/**
 * The photos of the administration pages. An account's own privacy settings do
 * not hide its photo from administrators, so these have their own route.
 */
class Avatars
{
    /** @return array{src: ?string, group: bool} */
    public static function user(?User $user): array
    {
        $path = $user === null || ! self::may('users.view') ? null : ProfilePhoto::path($user);

        return ['src' => $path === null ? null : route('admin.photo', ['kind' => 'user', 'id' => $user->getKey(), 'v' => pathinfo($path, PATHINFO_FILENAME)], false), 'group' => false];
    }

    /** Eager load "cover" for a list. @return array{src: ?string, group: bool} */
    public static function group(?Group $group): array
    {
        $cover = self::may('groups.view') ? $group?->cover : null;

        return ['src' => $cover === null ? null : route('admin.photo', ['kind' => 'group', 'id' => $group->getKey(), 'v' => $cover->getKey()], false), 'group' => true];
    }

    /** The photo route refuses the others: they get the placeholder. */
    private static function may(string $ability): bool
    {
        return (bool) auth()->user()?->canAdminister($ability);
    }

    /**
     * The accounts named by a list, with one query.
     *
     * @param  iterable<mixed>  $ids
     * @return Collection<int, User>
     */
    public static function accounts(iterable $ids): Collection
    {
        $ids = collect($ids)->filter()->unique();
        // One without a name, or gone, is called by its nickname.
        Person::prime($ids);

        return $ids->isEmpty() ? collect() : User::query()->whereKey($ids->all())->get()->keyBy(static fn (User $user): int => (int) $user->getKey());
    }
}
