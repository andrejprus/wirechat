<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\AutoArchivePeriod;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\ImportantMessage;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * Moves a member's inactive chats into their archive, when they asked for it.
 * It only fills `archived_at`; a new message brings a chat back as always.
 */
class AutoArchive
{
    private const int BATCH = 200;

    /** @return int how many chats were archived */
    public function run(Model $owner): int
    {
        if (! app(ChatArchive::class)->enabled()) {
            return 0;
        }

        $period = AutoArchivePeriod::from(Wirechat::settings($owner)->auto_archive_after);
        $before = $period->inactiveBefore(now());

        if ($before === null) {
            return 0;
        }

        $total = 0;

        do {
            // Read and written under one lock: a message cannot arrive in between.
            $done = WriteTransaction::run(Wirechat::participantModel(), function () use ($owner, $before): int {
                $ids = $this->inactive($owner, $before);

                return $ids === [] ? 0 : Wirechat::participantModelClass()::query()
                    ->whereKey($ids)->whereNull('archived_at')->update(['archived_at' => now()]);
            });
            $total += $done;
        } while ($done === self::BATCH);

        return $total;
    }

    /**
     * Up to one batch of the member's participant rows that may be archived:
     * nothing new for the whole period, nothing unread, nothing waiting for them,
     * no draft, no message they saved, and not taken out by hand since.
     *
     * @return list<int>
     */
    private function inactive(Model $owner, \DateTimeInterface $before): array
    {
        $awaiting = app(AwaitingReply::class);
        $keep = [...array_keys($awaiting->of($owner)), ...$awaiting->marked($owner)];

        $members = Wirechat::participantModelClass()::query()->whereParticipantable($owner);
        $table = $members->getModel()->getTable();
        $newest = fn (): Builder => $awaiting->newest($owner, $table);
        $messages = $newest()->getModel()->getTable();

        return array_values($members
            ->whereNull($table.'.archived_at')->whereNull($table.'.drafted_at')->whereNull($table.'.marked_unread_at')
            ->where($table.'.created_at', '<=', $before)
            ->where(fn (Builder $query) => $query->whereNull($table.'.unarchived_at')->orWhere($table.'.unarchived_at', '<=', $before))
            ->whereNotIn($table.'.conversation_id', $keep)
            ->whereHas('conversation', fn (Builder $chat) => $chat->whereIn('type', [ConversationType::PRIVATE, ConversationType::GROUP])
                ->whereDoesntHave('pendingMessageRequests'))
            ->whereNotIn($table.'.id', ImportantMessage::query()->select('participant_id'))
            // Something was said once, and nothing since the period began.
            ->whereExists($newest()->toBase())
            ->whereNotExists($newest()->where($messages.'.created_at', '>', $before)->toBase())
            ->whereNotExists($newest()->whereColumn($messages.'.participant_id', '!=', $table.'.id')
                ->where(fn (Builder $query) => $query->whereNull($table.'.conversation_read_at')
                    ->orWhereColumn($messages.'.created_at', '>', $table.'.conversation_read_at'))->toBase())
            ->orderBy($table.'.id')->limit(self::BATCH)->pluck($table.'.id')->all());
    }
}
