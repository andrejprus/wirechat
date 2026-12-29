<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Services\Statuses;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Mute;

/**
 * What the header of an open chat shows and offers. The caller has already checked
 * that the viewer may see the chat. `group` is a model: a header is never sent to a
 * browser as it is.
 *
 * `title` and `avatarUrl` are those of the group, or of the other person; `self` is
 * a chat with oneself, whose title is followed by "You".
 *
 * @phpstan-type Header array{
 *     group: ?Group, canReviewJoinRequests: bool, pendingJoinRequestsCount: int, latestJoinRequestId: int|string,
 *     joinRequestsSummary: ?string, ownsGroup: bool, hasMessageRequests: bool, hasActiveMessageRequest: bool,
 *     removableChat: bool, offersClearChat: bool, offersDeleteChat: bool, offersExitGroup: bool,
 *     conversationActionId: string, chatsRoute: ?string, muteDurations: array<int, string>, canMute: bool,
 *     hasChatMenu: bool, muted: bool, secretStartUrl: ?string, offersSearch: bool, self: bool,
 *     disappearing: bool, showsOnline: bool, verified: bool, announcement: ?string, avatarUrl: ?string, title: ?string
 * }
 */
class ChatHeaderPresenter
{
    /**
     * @param  mixed  $receiver  the other person of a private chat, the viewer in a chat with oneself, null in a group
     * @param  (Closure(): bool)|null  $canReviewJoinRequests  for a caller that has already asked the policy
     * @return Header
     */
    public function present(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        ?Participant $participant,
        mixed $receiver,
        ?Closure $canReviewJoinRequests = null,
    ): array {
        $group = $conversation->isGroup() ? $conversation->group : null;
        // The policy reads the group's conversation; hand it over instead of querying it again.
        $group?->setRelation('conversation', $conversation->withoutRelations());

        $reviews = $canReviewJoinRequests
            ? $canReviewJoinRequests()
            : $conversation->isGroup() && $panel->hasGroupInvitations()
                && Access::group($viewer, 'manageJoinRequests', $group, $participant);
        $hasMessageRequests = $panel->hasMessageRequests();
        [$pendingCount, $latestId] = $reviews && $group->requiresInviteApproval()
            ? $group->pendingJoinRequestSummary()
            : [0, 0];

        $hasActiveMessageRequest = $hasMessageRequests && $conversation->isPrivate() && $conversation->hasActiveMessageRequest();
        // The viewer's membership is already here: isOwnerOf() reads it from the relation.
        $ownsGroup = $conversation->isGroup() && $viewer !== null && method_exists($viewer, 'isOwnerOf')
            && $viewer->isOwnerOf($participant === null
                ? $conversation
                : $conversation->withoutRelations()->setRelation('participants', new Collection([$participant])));
        // Clear and Delete are offered only where the chat would accept them.
        $removableChat = Access::removableChat($conversation);
        $self = $conversation->isSelfConversation();

        return [
            'group' => $group,
            'canReviewJoinRequests' => $reviews,
            'pendingJoinRequestsCount' => $pendingCount,
            'latestJoinRequestId' => $latestId,
            'joinRequestsSummary' => $reviews
                ? trans_choice('wirechat::chat.group.join.requests.labels.summary', $pendingCount, ['count' => $pendingCount])
                : null,
            'ownsGroup' => $ownsGroup,
            'hasMessageRequests' => $hasMessageRequests,
            'hasActiveMessageRequest' => $hasActiveMessageRequest,
            'removableChat' => $removableChat,
            'offersClearChat' => $removableChat && $panel->hasClearChatAction(),
            'offersDeleteChat' => $removableChat && $panel->hasDeleteChatAction(),
            'offersExitGroup' => $conversation->isGroup() && ! $ownsGroup,
            'conversationActionId' => (string) $conversation->id,
            'chatsRoute' => $panel->chatsRouteIfRegistered(),
            'muteDurations' => Mute::DURATIONS,
            'canMute' => $participant !== null && ! $conversation->isSelf() && ! $hasActiveMessageRequest,
            // Closing is always possible. While a private request waits it is the only entry.
            'hasChatMenu' => $conversation->isGroup() || ! $hasActiveMessageRequest,
            'muted' => $participant !== null && Mute::active($participant->muted_until),
            // A separate chat next to this one. This one stays as it is.
            'secretStartUrl' => $participant !== null && $conversation->isPrivate() && ! $hasActiveMessageRequest
                && $panel->hasSecretChats() && app(SecretChats::class)->ready()
                ? route('wirechat.secret.'.$panel->getId().'.start', ['conversation' => $conversation->getKey()], false) : null,
            'offersSearch' => $panel->hasMessageSearch(),
            'self' => $self,
            'disappearing' => $conversation->hasDisappearingTurnedOn(),
            // The dot beside the other person's picture.
            'showsOnline' => $conversation->isPrivate() && $panel->hasPresence() && ! $self,
            'verified' => (bool) ($group?->meta['verified'] ?? false),
            'announcement' => filled($group?->meta['announcement'] ?? null) ? (string) $group->meta['announcement'] : null,
            'avatarUrl' => $conversation->isGroup()
                ? $group?->coverImageUrl('small', $panel)
                : $receiver->wirechat_avatar_url ?? null,
            'title' => $conversation->isGroup() ? $group?->name : $receiver?->wirechat_name,
        ];
    }

    /** Where the search inside a chat reads. */
    public function searchUrl(Panel $panel, Conversation $conversation): string
    {
        return route('wirechat.search.'.$panel->getId().'.chat', ['conversation' => $conversation->getKey()], false);
    }

    /**
     * The other person's status in a private chat.
     *
     * @return array{text: string, emoji: ?string, ends: ?int}|null
     */
    public function peerStatus(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation, mixed $receiver): ?array
    {
        $receiver = $conversation->isPrivate() ? $receiver : null;

        if (! $receiver instanceof Model || ! $viewer instanceof Model || ! $panel->hasStatuses()) {
            return null;
        }

        return app(Statuses::class)->shownTo($viewer, $receiver);
    }

    /** How many members a group has, as the header says it. Only a current member is told. */
    public function memberCount(Conversation $conversation): string
    {
        $count = $conversation->participants()->count();

        return trans_choice('wirechat::presence.group.members', $count, ['count' => $count]);
    }

    /**
     * The line under the title: who is typing, how many members there are and who
     * is online. Null where the chat has no such line.
     *
     * @param  string|null  $memberCount  that of memberCount(), null for whoever is not told it
     * @return array{memberCount: ?string, typing: bool, presence: bool}|null
     */
    public function statusLine(Panel $panel, Conversation $conversation, ?string $memberCount): ?array
    {
        $presence = $panel->hasPresence();

        if ($conversation->isGroup() ? $memberCount === null : ! $presence || $conversation->isSelfConversation()) {
            return null;
        }

        return [
            'memberCount' => $conversation->isGroup() ? $memberCount : null,
            'typing' => $presence && $panel->hasBroadcasting(),
            'presence' => $presence,
        ];
    }
}
