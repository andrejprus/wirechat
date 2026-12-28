<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;

/** Chats a member put away. It is their own: nobody else sees a difference. */
class ChatArchive
{
    /** Messages are written outside panel requests too, and a host without the feature needs no column. */
    public function enabled(): bool
    {
        return array_any(app(PanelRegistry::class)->all(), static fn ($panel): bool => $panel->hasChatArchive());
    }

    public function set(Participant $participant, bool $archived): void
    {
        if (($participant->archived_at !== null) !== $archived) {
            // Taking a chat out by hand is remembered, so it is not archived again at once.
            $participant->forceFill($archived ? ['archived_at' => now()] : ['archived_at' => null, 'unarchived_at' => now()])->save();
        }
    }

    /** Leaves the chat list with what the member archived, or with all the rest. */
    public function constrain(Builder $conversations, Model $member, bool $archived): Builder
    {
        $mine = static fn (Builder $participants) => $participants->whereParticipantable($member)->whereNotNull('archived_at');

        return $archived ? $conversations->whereHas('participants', $mine) : $conversations->whereDoesntHave('participants', $mine);
    }

    /** Whether the archive of the signed-in member lists anything: a deleted chat keeps its mark. */
    public function hasAny(Model $member, ?Panel $panel = null): bool
    {
        $conversations = Wirechat::conversationModel()->newQuery();
        // Driven by the archived memberships, so that nothing is read while there are none.
        $conversations->whereIn($conversations->getModel()->getQualifiedKeyName(), Participant::query()
            ->whereParticipantable($member)->whereNotNull('archived_at')->select('conversation_id'))
            ->withoutClosedSelfChats()->listable()->withoutDeleted()->withoutBlanksExceptNewGroups();

        return ($panel === null ? $conversations : $panel->applyConversationsQueryModifier($conversations, $member))->exists();
    }

    /**
     * A new message brings the chat back: to its writer always, to the others
     * unless they muted it.
     */
    public function onMessage(Message $message): void
    {
        if (isset($message->meta['service'])) {
            return;
        }

        Participant::query()->where('conversation_id', $message->conversation_id)
            ->whereNotNull('archived_at')
            ->where(fn (Builder $query) => $query->whereKey($message->participant_id)
                ->orWhereNull('muted_until')
                ->orWhere('muted_until', '<=', now()))
            ->update(['archived_at' => null]);
    }
}
