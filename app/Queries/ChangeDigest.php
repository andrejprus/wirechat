<?php

namespace Wirechat\Wirechat\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Pin;
use Wirechat\Wirechat\Models\ReplyMark;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ReplyMarks;
use Wirechat\Wirechat\Support\Enums\UnreadIndicatorType;
use Wirechat\Wirechat\Support\MarkedUnread;
use Wirechat\Wirechat\Support\Mute;

/**
 * A digest of what a chat, or the chat list, holds for one viewer. A panel
 * without broadcasting asks for it every few seconds and reads again only when
 * it differs. Nothing but the digest leaves the server.
 */
final readonly class ChangeDigest
{
    /** Chats at the top of the list that are looked at. */
    private const int LISTED = 60;

    /** Newest messages of an open chat that are looked at. */
    private const int RECENT = 50;

    public function __construct(private Panel $panel, private Model $viewer) {}

    /**
     * New, edited and deleted messages, reactions, pins, marks, what others have
     * read and the chat's own settings. The viewer's own read marker is left out:
     * showing a message writes it.
     */
    public function ofChat(Conversation $conversation): string
    {
        $id = $conversation->getKey();
        $message = Wirechat::messageModel();
        $participants = Wirechat::participantModelClass();

        $mine = $participants::query()->withoutGlobalScopes()->whereParticipantable($this->viewer)
            ->where('conversation_id', $id)->toBase()->first(['id', 'role', 'muted_until']);

        // Through the relation, so that what is hidden from this viewer does not count.
        $recent = $conversation->messages()
            ->orderByDesc($message->qualifyColumn('created_at'))
            ->orderByDesc($message->getQualifiedKeyName())
            ->limit(self::RECENT)
            ->toBase()
            ->get([
                $message->getQualifiedKeyName(), $message->qualifyColumn('participant_id'), $message->qualifyColumn('body'),
                $message->qualifyColumn('created_at'), $message->qualifyColumn('updated_at'),
            ]);

        $others = $this->totals(
            $participants::query()->withoutGlobalScopes()->where('conversation_id', $id)
                ->where(fn (Builder $query) => $query->where('participantable_id', '!=', $this->viewer->getKey())
                    ->orWhere('participantable_type', '!=', $this->viewer->getMorphClass())),
            'count(*) as members, count(exited_at) as gone, count(deleted_at) as removed, max(conversation_read_at) as read_to',
        );

        // A tick shows no more than that the viewer's newest message was read: later reads change nothing.
        $own = $recent->firstWhere('participant_id', $mine?->id);
        $others['read_to'] = $own === null ? null : min((string) $others['read_to'], (string) $own->created_at);

        $state = [
            $conversation->getRawOriginal('updated_at'),
            $conversation->getRawOriginal('disappearing_duration'),
            $conversation->getRawOriginal('disappearing_started_at'),
            $conversation->isGroup() ? $conversation->group()->toBase()->value('updated_at') : null,
            $recent->all(),
            // A message deleted further up leaves the newest ones as they are.
            $message->newQueryWithoutScopes()->where('conversation_id', $id)->count(),
            $others,
            $mine,
        ];

        if ($this->panel->hasMessageReactions()) {
            $state[] = $this->totals(
                Wirechat::messageReactionModelClass()::query()->whereIn('message_id', $recent->pluck($message->getKeyName())),
                'count(*) as total, max(id) as newest, max(updated_at) as changed',
            );
        }

        if ($this->panel->hasMessagePinning()) {
            $state[] = $this->totals(Pin::query()->where('conversation_id', $id), 'count(*) as total, max(id) as newest');
        }

        if ($this->panel->hasReplyMarks()) {
            $state[] = $this->totals(ReplyMark::query()->where('conversation_id', $id), 'count(*) as total, max(id) as newest');
        }

        if ($this->panel->hasMessageRequests()) {
            $state[] = $this->totals(
                Wirechat::messageRequestModelClass()::query()->where('conversation_id', $id),
                'count(*) as total, max(id) as newest, max(updated_at) as changed',
            );
        }

        return $this->digest($state);
    }

    /** New chats and messages, what is unread, muted or marked, group names and waiting requests. */
    public function ofList(): string
    {
        $table = Wirechat::conversationModelTable();
        $message = Wirechat::messageModel();

        $query = Wirechat::conversationModel()->newQuery();
        $query->whereHasParticipant($this->viewer->getKey(), $this->viewer->getMorphClass())
            ->withoutClosedSelfChats()
            ->listable();
        /** @var Builder<Conversation> $query the panel's modifier keeps the model */
        $query = $this->panel->applyConversationsQueryModifier($query, $this->viewer);

        $query->reorder()
            ->select([$table.'.id', $table.'.updated_at'])
            ->withLastMessageId()
            ->addSelect([
                // An edit of the previewed message changes neither its id nor the chat.
                'newest_changed_at' => $message->newQuery()
                    ->select($message->qualifyColumn('updated_at'))
                    ->whereColumn($message->qualifyColumn('conversation_id'), $table.'.id')
                    ->orderByDesc($message->qualifyColumn('created_at'))
                    ->orderByDesc($message->getQualifiedKeyName())
                    ->limit(1),
                'viewer_muted_until' => Mute::ofViewer($this->viewer),
                'viewer_marked_unread_at' => MarkedUnread::ofViewer($this->viewer),
            ]);

        // An unread message deleted further up changes the number and nothing else in the row.
        if ($this->panel->hasUnreadIndicator()) {
            if ($this->panel->getUnreadIndicatorType() === UnreadIndicatorType::Count) {
                $query->withUnreadCountFor($this->viewer);
            } else {
                $query->withUnreadExistsFor($this->viewer);
            }
        }

        if ($this->panel->hasReplyMarks()) {
            $query->addSelect(['viewer_owes_reply' => app(ReplyMarks::class)->owedBy($this->viewer)]);
        }

        $listed = $query->orderByDesc($table.'.updated_at')
            ->orderByDesc($table.'.id')
            ->limit(self::LISTED)
            ->toBase()
            ->get();

        return $this->digest([
            $listed->all(),
            // Reading, muting, archiving and drafting elsewhere write to the viewer's own rows.
            $this->totals(
                Wirechat::participantModelClass()::query()->withoutGlobalScopes()->whereParticipantable($this->viewer),
                'count(*) as chats, max(updated_at) as changed, max(conversation_read_at) as read_to',
            ),
            Wirechat::groupModelClass()::query()->whereIn('conversation_id', $listed->pluck('id'))
                ->toBase()->pluck('updated_at', 'conversation_id')->all(),
            $this->panel->hasMessageRequests()
                ? $this->totals(
                    Wirechat::messageRequestModelClass()::query()->pendingInvolving($this->viewer),
                    'count(*) as total, max(id) as newest, max(updated_at) as changed',
                )
                : null,
        ]);
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @return array<array-key, mixed>
     */
    private function totals(Builder $query, string $columns): array
    {
        return (array) $query->toBase()->selectRaw($columns)->first();
    }

    /** @param  array<int, mixed>  $state */
    private function digest(array $state): string
    {
        return hash('xxh128', serialize($state));
    }
}
