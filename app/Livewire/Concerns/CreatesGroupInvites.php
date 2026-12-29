<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\QueryException;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Support\WriteTransaction;

trait CreatesGroupInvites
{
    /**
     * The group's primary link for this panel, made by $create if there is none.
     *
     * @param  Closure(): Invite  $create
     */
    protected function findOrCreatePrimaryInvite(Conversation $conversation, Group $group, string $panelId, Closure $create): Invite
    {
        // Opening a dialog only takes the write lock when the link is missing.
        return $this->primaryInvites($group, $panelId)->first()
            ?? WriteTransaction::run($conversation, fn (): Invite => $this->primaryInvites($group, $panelId)->useWritePdo()->first() ?? $create());
    }

    /**
     * Revoke every primary link of the group for this panel and make a new one.
     *
     * @param  Closure(): Invite  $create
     */
    protected function replacePrimaryInvite(Conversation $conversation, Group $group, string $panelId, Closure $create): Invite
    {
        return WriteTransaction::run($conversation, function () use ($group, $panelId, $create): Invite {
            $this->primaryInvites($group, $panelId)->useWritePdo()->get()->each(fn (Invite $invite) => $invite->revoke());

            return $create();
        });
    }

    /** @return MorphMany<Invite, Group> */
    private function primaryInvites(Group $group, string $panelId): MorphMany
    {
        return $group->inviteLinks()->active()->forPanel($panelId)->primary()->latest('id');
    }

    protected function createInviteWithUniqueToken($inviteLinks, array $attributes, int $attempts = 5): Invite
    {
        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $inviteClass = Wirechat::inviteModelClass();

                return $inviteLinks->create(array_merge($attributes, [
                    'token' => $inviteClass::generateToken(),
                ]));
            } catch (QueryException $exception) {
                if ($attempt >= $attempts || ! $this->isDuplicateInviteTokenException($exception)) {
                    throw $exception;
                }
            }
        }

        throw new \RuntimeException('Unable to create a unique invite token.');
    }

    protected function isDuplicateInviteTokenException(QueryException $exception): bool
    {
        return str_contains($exception->getMessage(), 'token')
            && in_array((string) ($exception->errorInfo[0] ?? ''), ['23000', '23505'], true);
    }
}
