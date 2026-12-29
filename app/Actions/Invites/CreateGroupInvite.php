<?php

namespace Wirechat\Wirechat\Actions\Invites;

use Closure;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\QueryException;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;

/**
 * Creates an invite link of a group under a token nobody has yet. The caller
 * authorizes, rate limits and names the panel and the creator.
 */
class CreateGroupInvite
{
    /**
     * @param  MorphMany<Invite, Group>  $links  The group's invite links.
     * @param  array<string, mixed>  $attributes  Everything but the token.
     * @param  Closure(QueryException): bool  $isTaken  Whether the failure is a token somebody else just took.
     */
    public function handle(MorphMany $links, array $attributes, Closure $isTaken, int $attempts = 5): Invite
    {
        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $inviteClass = Wirechat::inviteModelClass();

                return $links->create(array_merge($attributes, [
                    'token' => $inviteClass::generateToken(),
                ]));
            } catch (QueryException $exception) {
                if ($attempt >= $attempts || ! $isTaken($exception)) {
                    throw $exception;
                }
            }
        }

        throw new \RuntimeException('Unable to create a unique invite token.');
    }
}
