<?php

namespace App\Moderation;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;

/**
 * Answers what a live case forbids: to the person acting and in a restricted
 * group. Scoped, so the groups are read once per request.
 */
class Enforcement
{
    /** Gate ability => the action it stands for. */
    private const array ABILITIES = [
        'createChats' => 'new_chats',
        'createGroups' => 'groups',
        'editGroupInfo' => 'groups',
        'managePermissions' => 'groups',
        'addMembers' => 'invitations',
        'inviteViaLink' => 'invitations',
        'manageInvites' => 'invitations',
        'forwardMessages' => 'forwarding',
    ];

    /** With all of these forbidden there is nothing to write at all. */
    private const array WRITING = ['messages', 'attachments', 'voice', 'video', 'reactions'];

    /** @var array<int, string>|null conversation id => "read_only" or "closed" */
    private ?array $groups = null;

    /** For Gate::before: false to deny, null to leave the decision to the policy. */
    public function gate(mixed $user, string $ability, array $arguments): ?bool
    {
        if (! $user instanceof User) {
            return null;
        }

        $conversation = $arguments[0] ?? null;
        $state = $conversation instanceof Conversation && in_array($ability, ['viewChat', 'sendMessage', 'forwardMessages'], true)
            ? $this->groupState((int) $conversation->getKey())
            : null;

        // A closed group opens to nobody, administrators included.
        if ($state === 'closed') {
            return false;
        }

        if ($user->isAdministrator()) {
            return null;
        }

        if (isset(self::ABILITIES[$ability]) && $user->isForbidden(self::ABILITIES[$ability])) {
            return false;
        }

        if ($ability === 'sendMessage' && array_all(self::WRITING, static fn (string $action): bool => $user->isForbidden($action))) {
            return false;
        }

        return $state === 'read_only' && $ability !== 'viewChat' ? false : null;
    }

    /** Refuses the write of the person acting. Without one (queues, the console) nothing is refused. */
    public function refuse(string $action, ?int $conversationId = null): void
    {
        $user = Auth::user();

        if (! $user instanceof User || $user->isAdministrator()) {
            return;
        }

        abort_if($user->isForbidden($action), 403, __('account::restrictions.forbidden'));
        abort_if($conversationId !== null && $this->groupState($conversationId) !== null, 403, __('account::restrictions.group_frozen'));
    }

    /** Nobody joins a closed group, whichever way they try. */
    public function refuseClosed(int $conversationId): void
    {
        abort_if($this->groupState($conversationId) === 'closed', 403, __('account::restrictions.group_frozen'));
    }

    /** @return list<int> The conversations of the groups that open to nobody. */
    public function closedConversations(): array
    {
        return array_keys($this->groupStates(), 'closed', true);
    }

    private function groupState(int $conversationId): ?string
    {
        return $this->groupStates()[$conversationId] ?? null;
    }

    /** @return array<int, string> */
    private function groupStates(): array
    {
        if ($this->groups === null) {
            $this->groups = [];

            if (Restriction::available()) {
                $types = Restriction::query()->scopes(['active'])->where('subject_type', 'group')->orderBy('id')->pluck('type', 'subject_id')->all();

                foreach ($types === [] ? [] : Group::query()->withoutGlobalScopes()->whereKey(array_keys($types))->pluck('conversation_id', 'id') as $id => $conversation) {
                    $this->groups[(int) $conversation] = $types[$id];
                }
            }
        }

        return $this->groups;
    }
}
