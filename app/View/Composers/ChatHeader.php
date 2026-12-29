<?php

namespace Wirechat\Wirechat\View\Composers;

use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Mute;

/**
 * livewire.chat.partials.header.
 */
class ChatHeader extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $component = $this->renderedBy($component, Chat::class);
        $panel = $component->panel();
        $conversation = $data['conversation'];

        $group = $conversation->isGroup() ? $conversation->group : null;
        // The policy reads the group's conversation; hand it over instead of querying it again.
        $group?->setRelation('conversation', $conversation->withoutRelations());

        $participant = $data['authParticipant'] ?? null;
        $canReviewJoinRequests = $conversation === $component->conversation && $participant === $component->authParticipant
            ? $component->canReviewRequests
            : $conversation->isGroup() && $panel->hasGroupInvitations()
                && Access::group(auth()->user(), 'manageJoinRequests', $group, $participant);
        $hasMessageRequests = $panel->hasMessageRequests();
        [$pendingCount, $latestId] = $canReviewJoinRequests && $group->requiresInviteApproval()
            ? $group->pendingJoinRequestSummary()
            : [0, 0];

        $hasActiveMessageRequest = $hasMessageRequests && $conversation->isPrivate() && $conversation->hasActiveMessageRequest();

        return [
            'group' => $group,
            'canReviewJoinRequests' => $canReviewJoinRequests,
            'pendingJoinRequestsCount' => $pendingCount,
            'latestJoinRequestId' => $latestId,
            // The viewer's membership is already here: isOwnerOf() reads it from the relation.
            'ownsGroup' => $conversation->isGroup() && auth()->user()?->isOwnerOf($participant === null
                ? $conversation
                : $conversation->withoutRelations()->setRelation('participants', new Collection([$participant]))),
            'hasMessageRequests' => $hasMessageRequests,
            'hasActiveMessageRequest' => $hasActiveMessageRequest,
            // Clear and Delete are offered only where the chat would accept them.
            'removableChat' => Access::removableChat($conversation),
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
        ];
    }
}
