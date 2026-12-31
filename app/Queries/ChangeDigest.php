<?php

namespace Wirechat\Wirechat\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Pin;
use Wirechat\Wirechat\Models\ReplyMark;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\MessageReceipts;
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
     * New, edited and deleted messages and their files, reactions, pins, marks, the
     * ticks of the viewer's messages, the group's photo and the chat's own settings. Only what the viewer is
     * shown takes part: a digest that moved would tell of the rest. The viewer's
     * own read marker is left out: showing a message writes it.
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
            'count(*) as members, count(exited_at) as gone, count(deleted_at) as removed',
        );

        // Receipts turned off, a request not yet accepted and a block stay hidden, as
        // in the ticks themselves. A read later than the newest message moves none.
        $ticks = $mine !== null && $recent->firstWhere('participant_id', $mine->id) !== null
            ? app(MessageReceipts::class)->covered($this->viewer, [$id])
            : null;

        $group = $conversation->isGroup() ? $conversation->group()->toBase()->first(['id', 'updated_at']) : null;

        $state = [
            $conversation->getRawOriginal('updated_at'),
            $conversation->getRawOriginal('disappearing_duration'),
            $conversation->getRawOriginal('disappearing_started_at'),
            $group?->updated_at,
            $group === null ? [] : $this->photos([$group->id]),
            $recent->all(),
            // A message deleted or edited further up leaves the newest ones as they are.
            (new MessageHistory($conversation))->visibleState(),
            $others,
            $ticks,
            $mine,
        ];

        // A video made smaller changes its file's row and nothing of the message. Files
        // that a request keeps from the viewer take no part.
        if (! $conversation->hidesAttachmentsFrom($this->viewer, $this->panel)) {
            $state[] = $this->totals(
                Wirechat::attachmentModelClass()::query()->where('attachable_type', $message->getMorphClass())
                    ->whereIn('attachable_id', $recent->pluck($message->getKeyName())),
                'count(*) as total, max(updated_at) as changed',
            );
        }

        if ($this->panel->hasMessageReactions()) {
            $state[] = $this->totals(
                Wirechat::messageReactionModelClass()::query()->whereIn('message_id', $recent->pluck($message->getKeyName())),
                'count(*) as total, max(id) as newest, max(updated_at) as changed',
            );
        }

        if ($this->panel->hasMessagePinning()) {
            // Another member's pin for themselves alone is not the viewer's to know of.
            $state[] = $this->totals(Pin::query()->where('conversation_id', $id)->shownTo($mine?->id), 'count(*) as total, max(id) as newest');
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

    /** New chats and messages, what is unread, muted or marked, group names and photos, and waiting requests with what was sent in them. */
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

        $groups = Wirechat::groupModelClass()::query()->whereIn('conversation_id', $listed->pluck('id'))
            ->orderBy('id')->toBase()->get(['id', 'conversation_id', 'updated_at']);

        return $this->digest([
            $listed->all(),
            // Reading, muting, archiving and drafting elsewhere write to the viewer's own rows.
            $this->totals(
                Wirechat::participantModelClass()::query()->withoutGlobalScopes()->whereParticipantable($this->viewer),
                'count(*) as chats, max(updated_at) as changed, max(conversation_read_at) as read_to',
            ),
            $groups->all(),
            $this->photos($groups->pluck('id')->all()),
            $this->panel->hasMessageRequests() ? $this->requests() : null,
        ]);
    }

    /**
     * The waiting requests, and the messages of those the viewer was sent. Who
     * is asked is no member yet, so no listed chat holds them. One statement,
     * as the list asks for this every few seconds.
     *
     * @return array<array-key, mixed>
     */
    private function requests(): array
    {
        $request = Wirechat::messageRequestModelClass();
        $message = Wirechat::messageModel();
        // Named apart: both halves are one row.
        $columns = static fn (string $of): string => "count(*) as {$of}_total, max(id) as {$of}_newest, max(updated_at) as {$of}_changed";

        $waiting = $request::query()->pendingInvolving($this->viewer)->toBase()->selectRaw($columns('waiting'));
        $sent = $message->newQuery()->whereIn(
            $message->qualifyColumn('conversation_id'),
            $request::query()->pending()->whereRecipient($this->viewer)->select('conversation_id'),
        )->toBase()->selectRaw($columns('sent'));

        return (array) $waiting->newQuery()->fromSub($waiting, 'waiting')->crossJoinSub($sent, 'sent')->first();
    }

    /**
     * A group's photo is a row of its own: another one changes neither the group
     * nor the chat. A new one may take a removed one's number, so the file counts too.
     *
     * @param  array<array-key, mixed>  $groups
     * @return array<array-key, mixed>
     */
    private function photos(array $groups): array
    {
        return $groups === [] ? [] : Wirechat::attachmentModelClass()::query()
            ->where('attachable_type', Wirechat::groupModel()->getMorphClass())
            ->whereIn('attachable_id', $groups)
            ->orderBy('id')
            ->toBase()
            ->get(['id', 'attachable_id', 'file_path', 'updated_at'])
            ->all();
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
