<?php

namespace App\Moderation;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Wirechat\Wirechat\Facades\Wirechat;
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
        'createChats' => RestrictionAction::NewChats,
        'createGroups' => RestrictionAction::Groups,
        'editGroupInfo' => RestrictionAction::Groups,
        'managePermissions' => RestrictionAction::Groups,
        'addMembers' => RestrictionAction::Invitations,
        'inviteViaLink' => RestrictionAction::Invitations,
        'manageInvites' => RestrictionAction::Invitations,
        'forwardMessages' => RestrictionAction::Forwarding,
    ];

    /** With all of these forbidden there is nothing to write at all. */
    private const array WRITING = [RestrictionAction::Messages, RestrictionAction::Attachments, RestrictionAction::Voice, RestrictionAction::Video, RestrictionAction::Reactions];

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
        if ($state === RestrictionType::Closed->value) {
            return false;
        }

        if ($user->isAdministrator()) {
            return null;
        }

        if (isset(self::ABILITIES[$ability]) && $user->isForbidden(self::ABILITIES[$ability])) {
            return false;
        }

        if ($ability === 'sendMessage' && array_all(self::WRITING, static fn (RestrictionAction $action): bool => $user->isForbidden($action))) {
            return false;
        }

        return $state === RestrictionType::ReadOnly->value && $ability !== 'viewChat' ? false : null;
    }

    /** Refuses the write of the person acting. Without one (queues, the console) nothing is refused. */
    public function refuse(RestrictionAction $action, ?int $conversationId = null): void
    {
        $user = Auth::user();

        if (! $user instanceof User || $user->isAdministrator()) {
            return;
        }

        abort_if($user->isForbidden($action), 403, __('account::restrictions.forbidden'));
        abort_if($conversationId !== null && $this->groupState($conversationId) !== null, 403, __('account::restrictions.group_frozen'));
    }

    /**
     * The rules an administrator set on one group, asked when something is written
     * to it. Staff are not held to them.
     *
     * @param  string  $kind  "message", "edit", "attachment" (before its file is known), "file" or "voice"
     */
    public function refuseByGroupRules(int $conversationId, string $kind, ?string $body = null): void
    {
        $user = Auth::user();

        if (! $user instanceof User || $user->isAdministrator() || ! GroupSettings::available()) {
            return;
        }

        $limited = GroupMemberLimit::query()->where('conversation_id', $conversationId)->where('user_id', $user->getKey())
            ->scopes(['inForce'])->exists();
        abort_if($limited, 403, __('account::groups.rules.read_only'));

        $settings = GroupSettings::query()->where('conversation_id', $conversationId)->first();

        if ($settings === null) {
            return;
        }

        abort_if($settings->archived, 403, __('account::groups.rules.archived'));
        abort_if($kind === 'file' && ! $settings->allow_files, 403, __('account::groups.rules.files'));
        abort_if($kind === 'voice' && ! $settings->allow_voice, 403, __('account::groups.rules.voice'));
        abort_if(! $settings->allow_links && $body !== null && preg_match('~(https?://|www\.|\b[a-z0-9-]+\.(com|net|org|ru|lt|io|me|info|biz|co|uk|de|fr|es|it|nl|pl|ua|by|kz|lv|ee|app|dev|xyz|top|site|online|shop|link|gg|tv|cc)\b)~i', $body) === 1, 403, __('account::groups.rules.links'));

        // An album or a text with files is one send, so it is asked once per request.
        $passed = 'wirechat.slow_mode.'.$conversationId;

        if ($settings->slow_mode > 0 && in_array($kind, ['message', 'attachment'], true) && ! request()->attributes->has($passed)) {
            $recent = Wirechat::messageModelClass()::query()->withoutGlobalScopes()->where('conversation_id', $conversationId)
                ->notMembership()
                ->where('created_at', '>', now()->subSeconds($settings->slow_mode))
                ->whereHas('participant', static fn ($member) => $member->withoutGlobalScopes()
                    ->where('participantable_type', $user->getMorphClass())->where('participantable_id', $user->getKey()))
                ->exists();
            abort_if($recent, 429, __('account::groups.rules.slow', ['seconds' => $settings->slow_mode]));
            request()->attributes->set($passed, true);
        }
    }

    /** A hidden or archived group takes no newcomers who join on their own, and no group takes more than its limit. */
    public function refuseJoin(int $conversationId, bool $own): void
    {
        $user = Auth::user();

        if (! $user instanceof User || $user->isStaff() || ! GroupSettings::available()) {
            return;
        }

        $settings = GroupSettings::query()->where('conversation_id', $conversationId)->first();

        if ($settings === null) {
            return;
        }

        abort_if($own && ($settings->hidden || $settings->archived), 403, __('account::groups.rules.no_joining'));
        $limit = $this->memberLimit($conversationId);
        abort_if($limit !== null && Wirechat::participantModelClass()::query()->where('conversation_id', $conversationId)->count() >= $limit,
            422, __('wirechat::chat.group.add_members.messages.members_limit_error', ['count' => $limit]));
    }

    /** The limit of members an administrator gave one group; null where none binds the person acting. */
    public function memberLimit(int $conversationId): ?int
    {
        $user = Auth::user();

        if (! $user instanceof User || $user->isStaff() || ! GroupSettings::available()) {
            return null;
        }

        return GroupSettings::query()->where('conversation_id', $conversationId)->first()?->member_limit;
    }

    /** Nobody joins a closed group, whichever way they try. */
    public function refuseClosed(int $conversationId): void
    {
        abort_if($this->groupState($conversationId) === RestrictionType::Closed->value, 403, __('account::restrictions.group_frozen'));
    }

    /** @return list<int> The conversations of the groups that open to nobody. */
    public function closedConversations(): array
    {
        return array_keys($this->groupStates(), RestrictionType::Closed->value, true);
    }

    /** @return list<int> The conversations of the groups under a restriction of any kind. */
    public function restrictedConversations(): array
    {
        return array_keys($this->groupStates());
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
                $types = Restriction::query()->scopes(['active', 'ofSubjectType' => [SubjectType::Group]])->orderBy('id')->pluck('type', 'subject_id')->all();

                foreach ($types === [] ? [] : Group::query()->withoutGlobalScopes()->whereKey(array_keys($types))->pluck('conversation_id', 'id') as $id => $conversation) {
                    $this->groups[(int) $conversation] = $types[$id];
                }
            }
        }

        return $this->groups;
    }
}
