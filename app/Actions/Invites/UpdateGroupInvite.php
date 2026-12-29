<?php

namespace Wirechat\Wirechat\Actions\Invites;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Wirechat\Wirechat\Models\Invite;

/**
 * Changes the name, expiry or join limit of an additional invite link. The token
 * stays, so a link already handed out keeps working. The caller authorizes,
 * checks that the link belongs to the group and rate limits.
 */
class UpdateGroupInvite
{
    /** The primary link has nothing to set, and an ended link stays ended. */
    public static function allows(Invite $invite): bool
    {
        return ! $invite->is_primary && $invite->revoked_at === null && ! $invite->isExpired();
    }

    /**
     * @param  array{name?: string|null, expires_at?: Carbon|null, limit?: int|null}  $changes  A key left out keeps its value.
     * @param  string  $limitField  The input a refused limit is shown under.
     */
    public function handle(Invite $invite, array $changes, string $limitField = 'limit'): Invite
    {
        return $invite->getConnection()->transaction(function () use ($invite, $changes, $limitField): Invite {
            $current = $invite->newQuery()->lockForUpdate()->findOrFail($invite->getKey());

            abort_unless(self::allows($current), 409);

            if (($changes['limit'] ?? null) !== null && $changes['limit'] <= $current->usages) {
                throw ValidationException::withMessages([
                    $limitField => __('wirechat::chat.group.invite_link.show.messages.limit_too_low', ['count' => $current->usages]),
                ]);
            }

            $current->fill(Arr::only($changes, ['name', 'expires_at', 'limit']))->save();

            return $current;
        });
    }
}
