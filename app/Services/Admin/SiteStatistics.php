<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Moderation\Restriction;
use App\Moderation\SubjectType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;

/** Counts over the whole site. No content is read. */
class SiteStatistics
{
    /** @return array{users: int, blocked: int, conversations: int, groups: int, messages: int, attachments: int} */
    public function totals(): array
    {
        $message = Wirechat::messageModel();

        return [
            'users' => User::query()->count(),
            'blocked' => Restriction::query()->scopes(['blocking', 'ofSubjectType' => [SubjectType::User]])->distinct()->count('subject_id'),
            'conversations' => Wirechat::conversationModelClass()::query()->withoutGlobalScopes()->count(),
            'groups' => Wirechat::groupModelClass()::query()->whereHas('conversation')->count(),
            // The viewer's own deletions must not lower the total.
            'messages' => Wirechat::messageModelClass()::query()->withoutGlobalScope(WithoutRemovedMessages::class)->notMembership()->count(),
            // Files sent in messages: group photos are attachments too.
            'attachments' => Wirechat::attachmentModelClass()::query()->where('attachable_type', $message->getMorphClass())->count(),
        ];
    }
}
