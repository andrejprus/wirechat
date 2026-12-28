<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Participant;

/** Chats a member set back to unread; see Conversation::markAsUnread(). */
final class MarkedUnread
{
    /** @return Builder<Participant> The viewer's memberships that carry the mark. */
    public static function of(Model|Authenticatable $viewer): Builder
    {
        return Wirechat::participantModelClass()::query()
            ->whereParticipantable($viewer)
            ->whereNotNull('marked_unread_at');
    }

    /**
     * The viewer's own mark of each listed chat, read along with the list.
     *
     * @return Builder<Participant>
     */
    public static function ofViewer(Model|Authenticatable $viewer): Builder
    {
        return self::of($viewer)
            ->select('marked_unread_at')
            ->whereColumn('conversation_id', (new (Wirechat::conversationModelClass()))->getQualifiedKeyName())
            ->limit(1);
    }
}
