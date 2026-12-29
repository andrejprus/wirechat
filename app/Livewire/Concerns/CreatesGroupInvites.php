<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\QueryException;
use Wirechat\Wirechat\Actions\Invites\CreateGroupInvite;
use Wirechat\Wirechat\Actions\Invites\FindOrCreatePrimaryInvite;
use Wirechat\Wirechat\Actions\Invites\ReplacePrimaryInvite;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;

trait CreatesGroupInvites
{
    /**
     * The group's primary link for this panel, made by $create if there is none.
     *
     * @param  Closure(): Invite  $create
     */
    protected function findOrCreatePrimaryInvite(Conversation $conversation, Group $group, string $panelId, Closure $create): Invite
    {
        return app(FindOrCreatePrimaryInvite::class)->handle($conversation, fn (): MorphMany => $this->primaryInvites($group, $panelId), $create);
    }

    /**
     * Revoke every primary link of the group for this panel and make a new one.
     *
     * @param  Closure(): Invite  $create
     */
    protected function replacePrimaryInvite(Conversation $conversation, Group $group, string $panelId, Closure $create): Invite
    {
        return app(ReplacePrimaryInvite::class)->handle($conversation, fn (): MorphMany => $this->primaryInvites($group, $panelId), $create);
    }

    /** @return MorphMany<Invite, Group> */
    private function primaryInvites(Group $group, string $panelId): MorphMany
    {
        return $group->inviteLinks()->active()->forPanel($panelId)->primary()->latest('id');
    }

    protected function createInviteWithUniqueToken($inviteLinks, array $attributes, int $attempts = 5): Invite
    {
        return app(CreateGroupInvite::class)->handle($inviteLinks, $attributes, $this->isDuplicateInviteTokenException(...), $attempts);
    }

    protected function isDuplicateInviteTokenException(QueryException $exception): bool
    {
        return str_contains($exception->getMessage(), 'token')
            && in_array((string) ($exception->errorInfo[0] ?? ''), ['23000', '23505'], true);
    }

    /**
     * A link for this panel by the signed-in user. The given attributes win.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function inviteAttributes(array $attributes): array
    {
        $auth = auth()->user();

        return array_merge([
            'panel_id' => $this->panel()->getId(),
            'created_by_id' => $auth?->getKey(),
            'created_by_type' => $auth?->getMorphClass(),
        ], $attributes);
    }
}
