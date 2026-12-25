<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Support\Access;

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

        $group = $conversation->group;
        // The policy reads the group's conversation; hand it over instead of querying it again.
        $group?->setRelation('conversation', $conversation->withoutRelations());

        $canReviewJoinRequests = $conversation->isGroup() && $panel->hasGroupInvitations()
            && Access::group(auth()->user(), 'manageJoinRequests', $group, $data['authParticipant'] ?? null);
        $hasMessageRequests = $panel->hasMessageRequests();
        $pendingCount = $canReviewJoinRequests && $group->requiresInviteApproval() ? $group->pendingJoinRequests()->count() : 0;

        return [
            'group' => $group,
            'canReviewJoinRequests' => $canReviewJoinRequests,
            'pendingJoinRequestsCount' => $pendingCount,
            'latestJoinRequestId' => $pendingCount > 0 ? $group->pendingJoinRequests()->latest('id')->value('id') : 0,
            'ownsGroup' => $conversation->isGroup() && auth()->user()?->isOwnerOf($conversation),
            'hasMessageRequests' => $hasMessageRequests,
            'hasActiveMessageRequest' => $hasMessageRequests && $conversation->isPrivate() && $conversation->hasActiveMessageRequest(),
            'conversationActionId' => (string) $conversation->id,
            'chatsRoute' => $panel->chatsRouteIfRegistered(),
        ];
    }
}
