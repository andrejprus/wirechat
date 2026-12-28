<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Casts\AsTypedColumn;
use Wirechat\Wirechat\Database\Factories\MessageRequestFactory;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Events\ConversationAccessRevoked;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Concerns\HasTypedColumns;
use Wirechat\Wirechat\Support\MessageRequestData;
use Wirechat\Wirechat\Support\MorphPairs;

/**
 * @property int $id
 * @property int|string|null $conversation_id
 * @property int $sender_id
 * @property string $sender_type
 * @property int $recipient_id
 * @property string $recipient_type
 * @property MessageRequestStatus $status
 * @property int|null $reviewed_by_id
 * @property string|null $reviewed_by_type
 * @property Carbon|null $reviewed_at
 * @property array<string, mixed>|null $data
 * @property MessageRequestData $typed_data `data` as a value object
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Conversation|null $conversation
 * @property-read Model|\Eloquent|null $recipient
 * @property-read Model|\Eloquent|null $reviewedBy
 * @property-read Model|\Eloquent|null $sender
 *
 * @mixin \Eloquent
 */
class MessageRequest extends Model
{
    use HasFactory;
    use HasTypedColumns;

    #[\Override]
    protected $fillable = [
        'conversation_id',
        'sender_id',
        'sender_type',
        'recipient_id',
        'recipient_type',
        'status',
        'reviewed_by_id',
        'reviewed_by_type',
        'reviewed_at',
        'data',
    ];

    #[\Override]
    protected $casts = [
        'status' => MessageRequestStatus::class,
        'reviewed_at' => 'datetime',
        'data' => 'array',
    ];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('message_requests');

        parent::__construct($attributes);
    }

    #[\Override]
    protected function typedColumns(): array
    {
        return ['typed_data' => AsTypedColumn::class.':'.MessageRequestData::class.',data'];
    }

    protected static function newFactory()
    {
        return MessageRequestFactory::new();
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Wirechat::conversationModelClass());
    }

    /** @return MorphTo<Model, $this> */
    public function sender(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return MorphTo<Model, $this> */
    public function recipient(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return MorphTo<Model, $this> */
    public function reviewedBy(): MorphTo
    {
        return $this->morphTo('reviewedBy', 'reviewed_by_type', 'reviewed_by_id');
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', MessageRequestStatus::PENDING);
    }

    public function scopeAccepted(Builder $query): void
    {
        $query->where('status', MessageRequestStatus::ACCEPTED);
    }

    public function scopeDismissed(Builder $query): void
    {
        $query->where('status', MessageRequestStatus::DISMISSED);
    }

    /** Sent or received by this person. */
    public function scopeInvolving(Builder $query, Model|Authenticatable $person): void
    {
        $query->where(function (Builder $query) use ($person): void {
            $query->where(fn (Builder $received) => $received->whereRecipient($person))
                ->orWhere(fn (Builder $sent) => $sent->whereSender($person));
        });
    }

    /**
     * The status sits beside each identity, so that the planner can use the
     * recipient/status and sender/status indexes independently.
     *
     * @param  Builder<static>  $query
     */
    public function scopePendingInvolving(Builder $query, Model|Authenticatable $person): void
    {
        $query->where(function (Builder $query) use ($person): void {
            $query->where(fn ($received) => $received->whereRecipient($person)->pending())
                ->orWhere(fn ($sent) => $sent->whereSender($person)->pending());
        });
    }

    public function scopeReviewedSince(Builder $query, \DateTimeInterface $since): void
    {
        $query->where('reviewed_at', '>', $since);
    }

    public function scopeWhereSender(Builder $query, Model|Authenticatable $sender): void
    {
        MorphPairs::one($query, $sender, 'sender');
    }

    public function scopeWhereRecipient(Builder $query, Model|Authenticatable $recipient): void
    {
        MorphPairs::one($query, $recipient, 'recipient');
    }

    public function scopeWhereInvolvesPair(Builder $query, Model|Authenticatable $first, Model|Authenticatable $second): void
    {
        $query->where(function (Builder $pairQuery) use ($first, $second) {
            $pairQuery
                ->where(function (Builder $forward) use ($first, $second) {
                    $forward->whereSender($first)->whereRecipient($second);
                })
                ->orWhere(function (Builder $reverse) use ($first, $second) {
                    $reverse->whereSender($second)->whereRecipient($first);
                });
        });
    }

    /**
     * Messages the sender has put into this thread while it was pending. The
     * stored counter survives deletions; the row count covers messages that
     * were sent without reserving a slot.
     */
    public function usedPendingMessages(): int
    {
        $participant = Wirechat::participantModelClass()::withoutGlobalScopes()
            ->where('conversation_id', $this->conversation_id)
            ->where('participantable_id', $this->sender_id)
            ->where('participantable_type', $this->sender_type)
            ->first();

        $stored = $participant === null || $this->conversation_id === null ? 0 : Wirechat::messageModelClass()::withoutGlobalScopes()
            ->where('conversation_id', $this->conversation_id)
            ->where('participant_id', $participant->getKey())
            ->count();

        return max($this->typed_data->pendingMessages(), $stored);
    }

    /**
     * Claim slots for messages that are about to be sent. Returns false, and
     * claims nothing, when they do not all fit under the limit.
     */
    public function reservePendingMessages(int $count, int $limit): bool
    {
        return $this->getConnection()->transaction(function () use ($count, $limit): bool {
            // Writing first reserves the SQLite write lock before reading.
            $this->newQuery()->whereKey($this->getKey())->update([$this->getUpdatedAtColumn() => now()]);

            $request = $this->newQuery()->whereKey($this->getKey())->useWritePdo()->first();

            if (! $request) {
                return true;
            }

            $used = $request->usedPendingMessages();

            if ($used + $count > $limit) {
                return false;
            }

            $request->forceFill(['typed_data' => $request->typed_data->withPendingMessages($used + $count)])->save();

            return true;
        }, attempts: 3);
    }

    /** Give back slots claimed for a send that failed. */
    public function releasePendingMessages(int $count): void
    {
        $this->getConnection()->transaction(function () use ($count): void {
            // Writing first, as in reservePendingMessages(), so that no other count is lost.
            $this->newQuery()->whereKey($this->getKey())->update([$this->getUpdatedAtColumn() => now()]);

            $request = $this->newQuery()->whereKey($this->getKey())->useWritePdo()->first();

            $request?->forceFill(['typed_data' => $request->typed_data->withPendingMessages(
                max(0, $request->typed_data->pendingMessages() - $count),
            )])->save();
        }, attempts: 3);
    }

    public function approve(Model|Authenticatable|null $reviewedBy = null): void
    {
        $this->forceFill([
            'status' => MessageRequestStatus::ACCEPTED,
            'reviewed_by_id' => $reviewedBy?->getKey(),
            'reviewed_by_type' => $reviewedBy?->getMorphClass(),
            'reviewed_at' => now(),
        ])->save();
    }

    public function dismiss(Model|Authenticatable|null $reviewedBy = null): void
    {
        $this->forceFill([
            'status' => MessageRequestStatus::DISMISSED,
            'reviewed_by_id' => $reviewedBy?->getKey(),
            'reviewed_by_type' => $reviewedBy?->getMorphClass(),
            'reviewed_at' => now(),
        ])->save();

        // The recipient could read the chat only while the request was pending.
        ConversationAccessRevoked::dispatch($this->conversation_id, [['type' => $this->recipient_type, 'id' => $this->recipient_id]]);
    }
}
