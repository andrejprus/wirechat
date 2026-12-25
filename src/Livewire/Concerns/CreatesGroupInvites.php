<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\QueryException;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Support\WriteTransaction;

trait CreatesGroupInvites
{
    /**
     * The group's primary link for this panel, created if there is none.
     */
    protected function resolvePrimaryInvite(Conversation $conversation, Group $group, string $panelId): Invite
    {
        // Opening a dialog only takes the write lock when the link is missing.
        return $this->primaryInvites($group, $panelId)->first()
            ?? WriteTransaction::run($conversation, fn (): Invite => $this->primaryInvites($group, $panelId)->lockForUpdate()->first()
                ?? $this->createPrimaryInvite($group, $panelId));
    }

    /**
     * Revoke every primary link of the group for this panel and create a new one.
     */
    protected function replacePrimaryInvite(Conversation $conversation, Group $group, string $panelId): Invite
    {
        return WriteTransaction::run($conversation, function () use ($group, $panelId): Invite {
            $this->primaryInvites($group, $panelId)->lockForUpdate()->get()->each(fn (Invite $invite) => $invite->revoke());

            return $this->createPrimaryInvite($group, $panelId);
        });
    }

    private function primaryInvites(Group $group, string $panelId)
    {
        return $group->inviteLinks()->active()->where('panel_id', $panelId)->primary()->latest('id');
    }

    private function createPrimaryInvite(Group $group, string $panelId): Invite
    {
        $auth = auth()->user();

        return $this->createInviteWithUniqueToken($group->inviteLinks(), [
            'panel_id' => $panelId,
            'created_by_id' => $auth?->getKey(),
            'created_by_type' => $auth?->getMorphClass(),
            'is_primary' => true,
        ]);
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
