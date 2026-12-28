<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Casts\AsTypedColumn;
use Wirechat\Wirechat\Database\Factories\MessageFactory;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Facades\WirechatEncryption;
use Wirechat\Wirechat\Helpers\Helper;
use Wirechat\Wirechat\Models\Concerns\HasTypedColumns;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedActionScope;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\UnreadMessages;
use Wirechat\Wirechat\Services\ChatArchive;
use Wirechat\Wirechat\Services\ReplyMarks;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\InviteLookups;
use Wirechat\Wirechat\Support\Mentions;
use Wirechat\Wirechat\Support\MessageMeta;
use Wirechat\Wirechat\Support\MessageSignatures;
use Wirechat\Wirechat\Traits\Actionable;

/**
 * @property int $id
 * @property int|null $conversation_id
 * @property int $participant_id
 * @property int|null $reply_id
 * @property string|null $body
 * @property MessageType $type
 * @property array|null $meta
 * @property MessageMeta $typed_meta `meta` as a value object
 * @property Carbon|null $kept_at filled when a message is kept from disappearing
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Action> $actions
 * @property-read int|null $actions_count
 * @property-read Attachment|null $attachment
 * @property-read Collection<int, MessageReaction> $reactions
 * @property-read Conversation|null $conversation
 * @property-read Message|null $parent
 * @property-read Message|null $reply
 * @property-read Model|\Eloquent $sendable
 * @property-read Participant|null $participant
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Message newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Message newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Message onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|Message query()
 * @method static \Illuminate\Database\Eloquent\Builder|Message whereBody($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Message whereConversationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Message whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Message whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Message whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Message whereIsNotOwnedBy(\Illuminate\Database\Eloquent\Model|\Illuminate\Contracts\Auth\Authenticatable $user)
 * @method static \Illuminate\Database\Eloquent\Builder|Message whereKeptAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Message whereMeta($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Message whereReplyId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Message whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Message whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Message withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|Message withoutTrashed()
 *
 * @mixin \Eloquent
 */
// TODO:update all references of sendable_id and type tp particiapnt id
class Message extends Model
{
    use Actionable;
    use HasFactory;
    use HasTypedColumns;
    use SoftDeletes;

    /** @deprecated Not used: lookups are kept per request in {@see InviteLookups}. */
    protected static array $groupInvitePreviewCache = [];

    /** @deprecated Not used: lookups are kept per request in {@see InviteLookups}. */
    protected static array $groupInviteTokenCache = [];

    #[\Override]
    public $timestamps = true;

    #[\Override]
    protected $fillable = [
        'body',
        'participant_id',
        'reply_id',
        'conversation_id',
        'type',
        'meta',
        'kept_at',
    ];

    #[\Override]
    protected $casts = [
        'type' => MessageType::class,
        'meta' => 'array',
        'kept_at' => 'datetime',
    ];

    /** @var list<string> */
    #[\Override]
    protected $hidden = ['signature', 'signature_key', 'signed_facts'];

    /** The columns whose change needs a new signature. */
    private const array SIGNED = ['uid', 'conversation_id', 'participant_id', 'reply_id', 'type', 'body', 'meta', 'created_at'];

    /** The verdict on the stored row, kept until it changes. */
    private ?string $signatureStatus = null;

    /** Whether `body` holds plain text assigned since the row was read or written. */
    private bool $bodyAssigned = false;

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('messages');

        parent::__construct($attributes);
    }

    #[\Override]
    protected function typedColumns(): array
    {
        return ['typed_meta' => AsTypedColumn::class.':'.MessageMeta::class.',meta'];
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Wirechat::conversationModelClass());
    }

    /**
     * @deprecated Use $message->user instead via the participant relationship.
     * @see Message::getUserAttribute()
     * Previously, messages had a polymorphic `sendable` relationship (sendable_type/sendable_id),
     * but now messages are linked to a participant, which provides the actual user.
     * So both $message->sendable and $message->user return the participantable.
     */
    public function getSendableAttribute()
    {
        return $this->getUserAttribute();
    }

    /**
     * Relationship to the Participant model.
     *
     * Each message belongs to a participant. This allows you to access
     * the participant who sent the message via `$message->participant`.
     *
     * The author may have left the group or been removed since: what they wrote
     * stays, under their name, for those who are still members. What the reader
     * may see is decided by the reader's own membership (WithoutRemovedMessages).
     *
     * @return BelongsTo<Participant, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Wirechat::participantModelClass(), 'participant_id')
            ->withoutGlobalScopes(['withoutExited', WithoutRemovedActionScope::class]);
    }

    /**
     * Match only full, active participant rows fetched for this read. The
     * caller still loads missing authors through the scoped relationship.
     *
     * @internal
     *
     * @param  iterable<Message>  $messages
     * @param  Collection<array-key, Participant>  $participants
     */
    public static function matchParticipants(iterable $messages, Collection $participants): void
    {
        $byId = $participants->keyBy('id');
        foreach ($messages as $message) {
            if ($message::class !== self::class || $message->relationLoaded('participant')) {
                continue;
            }
            $member = $byId->get($message->participant_id);
            if ($member instanceof Participant && $member::class === Participant::class
                && $member->conversation_id === $message->conversation_id
                && $member->getConnectionName() === $message->getConnectionName()) {
                $message->setRelation('participant', $member);
            }
        }
    }

    /**
     * Accessor to get the actual user (participantable) who sent the message.
     *
     * Since participants are polymorphic (`participantable`), this returns
     * the underlying user model (e.g., `User`) associated with the participant.
     * You can access it via `$message->user`.
     */
    public function getUserAttribute()
    {
        return $this->participant?->participantable;
    }

    /**
     * since you have a non-standard namespace;
     * the resolver cannot guess the correct namespace for your Factory class.
     * so we exlicilty tell it the correct namespace
     */
    protected static function newFactory()
    {
        return MessageFactory::new();
    }

    #[\Override]
    protected static function booted()
    {
        // Add scope if authenticated
        static::addGlobalScope(WithoutRemovedMessages::class);

        static::saving(function (Message $message) {
            // What fails its check stays exactly as stored.
            if (! $message->bodyAssigned && $message->isTampered()) {
                return;
            }

            $body = $message->plainBody($message->attributes['body'] ?? null);

            if ($message->type !== MessageType::ATTACHMENT) {
                $trimmedBody = trim((string) $body);

                if ($trimmedBody === '') {
                    $message->type = MessageType::TEXT;
                } else {
                    $message->type = Wirechat::containsLink($trimmedBody)
                        ? MessageType::LINK
                        : MessageType::TEXT;
                }
            }

            $message->encryptBodyForStorage($body);
        });

        // Every way of sending creates the message here.
        static::created(function (Message $message): void {
            $archive = app(ChatArchive::class);

            if ($archive->enabled()) {
                $archive->onMessage($message);
            }

            $marks = app(ReplyMarks::class);

            if ($marks->enabled()) {
                $marks->resolve($message);
            }
        });

        // listen to deleted
        static::deleted(function ($message) {

            // A soft delete does not cascade, and a deleted message asks nothing.
            if (app(ReplyMarks::class)->enabled()) {
                app(ReplyMarks::class)->unmark($message);
            }

            $message->attachment?->delete();

            // Use a DB transaction to ensure atomicity
            DB::transaction(function () use ($message) {
                // Delete associated actions (polymorphic actionable relation)
                $message->actions()->delete();
            });
        });
    }

    /** A stored text that fails its signature is never shown. */
    public function getBodyAttribute(?string $value): ?string
    {
        // Lists, search and notices show this instead of the ciphertext of a secret chat.
        if (is_string($value) && app(SecretChats::class)->isSecret($this->attributes['conversation_id'] ?? null)) {
            return __('wirechat::secret.encrypted_message');
        }

        if (! $this->bodyAssigned && $this->isTampered()) {
            return __('wirechat::chat.labels.tampered');
        }

        return $this->plainBody($value);
    }

    /**
     * Whether the stored row was changed outside the application. A row read
     * without all signed columns cannot be judged and counts as unchanged.
     */
    public function isTampered(): bool
    {
        if (! $this->exists) {
            return false;
        }

        $signatures = app(MessageSignatures::class);
        $status = $this->signatureStatus ??= $signatures->messageStatus($this->original);

        $tampered = match ($status) {
            MessageSignatures::FAILED => true,
            MessageSignatures::UNSIGNED => $signatures->strict(),
            MessageSignatures::OK => $this->senderReplaced($signatures),
            default => false,
        };

        if ($tampered) {
            $signatures->report('message', $this->getKey());
        }

        return $tampered;
    }

    /** Whether the participant row now names somebody else. Only asked when it is loaded anyway. */
    private function senderReplaced(MessageSignatures $signatures): bool
    {
        $participant = $this->relations['participant'] ?? null;

        if (! $participant instanceof Model) {
            return false;
        }

        $row = $participant->getAttributes();

        return isset($row['participantable_type'], $row['participantable_id'])
            && $signatures->signedSender($this->original) !== [(string) $row['participantable_type'], (string) $row['participantable_id']];
    }

    #[\Override]
    protected function getAttributesForInsert()
    {
        $signatures = app(MessageSignatures::class);

        if ($signatures->ready($this)) {
            // The column's default, written out so that what is signed is what is stored.
            $this->attributes += ['type' => MessageType::TEXT->value];

            // A copied model must not copy the identity of another message.
            $row = ['uid' => null] + $this->attributes + ['conversation_id' => null, 'participant_id' => null,
                'reply_id' => null, 'body' => null, 'meta' => null, 'created_at' => null];

            $this->attributes = $signatures->signMessage($row, $this->senderFacts($signatures, $row['participant_id'])) + $this->attributes;
        }

        return parent::getAttributesForInsert();
    }

    /**
     * Sign a changed message again, but never one that already failed its
     * check: saving it must not approve what somebody else wrote.
     */
    #[\Override]
    protected function getDirtyForUpdate()
    {
        $dirty = parent::getDirtyForUpdate();
        $signatures = app(MessageSignatures::class);

        if (array_intersect_key($dirty, array_flip(self::SIGNED)) === [] || ! $signatures->ready($this)) {
            return $dirty;
        }

        $stored = $this->newQueryWithoutScopes()->whereKey($this->getKey())->toBase()->first();

        if ($stored === null) {
            return $dirty;
        }

        $stored = (array) $stored;
        $status = $signatures->messageStatus($stored);
        $row = $dirty + $stored;
        $sender = $status === MessageSignatures::OK ? $signatures->signedSender($stored) : null;

        if ($status === MessageSignatures::FAILED
            || ($status === MessageSignatures::UNSIGNED && $signatures->strict())
            || ($sender !== null && $sender !== $signatures->sender($this, $stored['participant_id']))) {
            return $dirty;
        }

        $columns = $signatures->signMessage($row, $signatures->sender($this, $row['participant_id']));
        $this->attributes = $columns + $this->attributes;

        return $dirty + $columns;
    }

    /** @return array{0: string, 1: string} */
    private function senderFacts(MessageSignatures $signatures, mixed $participantId): array
    {
        $participant = $this->relations['participant'] ?? null;

        return $participant instanceof Model && (string) $participant->getKey() === (string) $participantId
            ? [(string) $participant->getAttribute('participantable_type'), (string) $participant->getAttribute('participantable_id')]
            : $signatures->sender($this, $participantId);
    }

    #[\Override]
    public function syncOriginal()
    {
        $this->signatureStatus = null;

        return parent::syncOriginal();
    }

    #[\Override]
    public function syncOriginalAttributes($attributes)
    {
        $this->signatureStatus = null;

        return parent::syncOriginalAttributes(is_array($attributes) ? $attributes : func_get_args());
    }

    /** The text without the check, for writing it back and signing it. */
    private function plainBody(?string $value): ?string
    {
        if ($this->bodyAssigned) {
            return $value;
        }

        $meta = is_array($this->meta) ? $this->meta : [];
        $envelope = $this->storedEncryptionEnvelope();

        if ($envelope !== null) {
            $meta['encryption'] ??= $envelope;
        }

        return WirechatEncryption::decryptStringFromStorage($value, $meta);
    }

    public function setBodyAttribute(?string $value): void
    {
        $this->attributes['body'] = $value;
        $this->bodyAssigned = true;
    }

    #[\Override]
    public function setRawAttributes(array $attributes, $sync = false)
    {
        $this->bodyAssigned = false;
        $this->signatureStatus = null;

        return parent::setRawAttributes($attributes, $sync);
    }

    /**
     * How the stored body was encrypted, when it was. `meta` may have been replaced since.
     *
     * @return array<string, mixed>|null
     */
    private function storedEncryptionEnvelope(): ?array
    {
        $meta = $this->exists ? $this->getOriginal('meta') : null;
        $envelope = is_array($meta) ? ($meta['encryption'] ?? null) : null;

        return is_array($envelope) ? $envelope : null;
    }

    protected function encryptBodyForStorage(?string $body): void
    {
        $rawBody = $this->getAttributes()['body'] ?? null;

        // A body nobody assigned stays as stored if it is already encrypted.
        if (! $this->bodyAssigned && is_string($rawBody) && WirechatEncryption::isEncrypted($rawBody)) {
            $envelope = $this->storedEncryptionEnvelope();

            $meta = is_array($this->meta) ? $this->meta : [];

            if ($envelope !== null && ! isset($meta['encryption'])) {
                $this->meta = [...$meta, 'encryption' => $envelope];
            }

            return;
        }

        $meta = is_array($this->meta) ? $this->meta : null;
        $encrypted = WirechatEncryption::encryptStringForStorage($body, $meta);

        $this->attributes['body'] = $encrypted['body'];
        $this->bodyAssigned = false;

        // `meta` that is broken, empty or no array stays as stored unless the envelope changes.
        if (($encrypted['meta']['encryption'] ?? null) !== ($meta['encryption'] ?? null)) {
            $this->meta = $encrypted['meta'];
        }
    }

    /**
     * Emoji reactions. Only query these when the panel has message reactions enabled.
     *
     * @return HasMany<MessageReaction, $this>
     */
    public function reactions(): HasMany
    {
        return $this->hasMany(Wirechat::messageReactionModelClass(), 'message_id');
    }

    /**
     * Whether the text was changed after sending.
     */
    public function isEdited(): bool
    {
        return $this->typed_meta->isEdited();
    }

    /**
     * Replace the text of the message and mark it as edited.
     * Saving through the model keeps encryption and the message type correct.
     *
     * @param  list<array{type: string, id: int|string, label: string}>  $mentions  Names picked while editing.
     */
    public function editBody(string $body, array $mentions = []): bool
    {
        if ($this->isTampered()) {
            return false;
        }

        $this->typed_meta = $this->typed_meta->edited(now());
        $this->body = $body;

        // A name taken out of the text no longer mentions anybody.
        if (isset($this->meta['mentions']) || $mentions !== []) {
            $this->meta = ['mentions' => Mentions::present(Mentions::merge($this->meta['mentions'] ?? [], $mentions), $body)] + ($this->meta ?? []);
        }

        return $this->save();
    }

    /** @return MorphOne<Attachment, $this> */
    public function attachment(): MorphOne
    {
        return $this->morphOne(Wirechat::attachmentModelClass(), 'attachable');
    }

    public function hasAttachment(): bool
    {
        return $this->attachment()->exists();
    }

    public function isAttachment(): bool
    {
        return $this->type === MessageType::ATTACHMENT;
    }

    public function isLink(): bool
    {
        return $this->type === MessageType::LINK;
    }

    /**
     * Check if the message has been read by a specific user.
     */
    public function readBy(Model|Participant $user): bool
    {
        if ($user instanceof Participant) {
            $user = $user->participantable;
        }

        $conversation = $this->conversation;
        if ($conversation::class !== Conversation::class) {
            return $conversation->getUnreadCountFor($user) <= 0;
        }

        return ! (new UnreadMessages($user))->inConversation($conversation)?->exists();
    }

    /**
     * Check if the message is owned by user
     */
    public function ownedBy($user): bool
    {
        return $user instanceof Model && $this->participant?->isParticipantable($user) === true;
    }

    public function belongsToAuth(): bool
    {
        return $this->ownedBy(auth()->user());
    }

    /** @return BelongsTo<Message, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Wirechat::messageModelClass(), 'reply_id')->withoutGlobalScope(WithoutRemovedMessages::class)->withTrashed();
    }

    /** @return HasOne<Message, $this> */
    public function reply(): HasOne
    {
        return $this->hasOne(Wirechat::messageModelClass(), 'reply_id');
    }

    // Method to check if the message has a reply
    public function hasReply(): bool
    {
        // Also replies the current user no longer sees: the others still do.
        return $this->reply()->withoutGlobalScopes()->exists();
    }

    // Method to check if the message has a parent
    public function hasParent(): bool
    {
        return $this->parent()->exists();
    }

    /** A line about a member, such as who joined. */
    public function isMembershipMessage(): bool
    {
        return is_string($this->meta['service']['event'] ?? null) && ! $this->isTampered();
    }

    /** Without the lines about members: they are not somebody writing. */
    public function scopeNotMembership(Builder $query): void
    {
        $meta = $query->getQuery()->getGrammar()->wrap($query->qualifyColumn('meta'));

        // json_extract() fails on a `meta` that is no JSON, so it is asked only about the others.
        $query->whereRaw("case when json_valid($meta) then json_extract($meta, '$.service.event') end is null");
    }

    /** Not a notice the system wrote about the chat. */
    public function scopeNotService(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('meta')->orWhereNull('meta->service'));
    }

    public function scopeFileMessages(Builder $query): void
    {
        $query->where('type', MessageType::ATTACHMENT);
    }

    public function scopeExceptFileMessages(Builder $query): void
    {
        $query->where('type', '!=', MessageType::ATTACHMENT);
    }

    public function scopeLinkMessages(Builder $query): void
    {
        $query->where('type', MessageType::LINK);
    }

    /** Written by anyone but this participant. */
    public function scopeFromOthers(Builder $query, int|string|null $participantId): void
    {
        $query->where('participant_id', '!=', $participantId);
    }

    /**
     * Messages of a disappearing chat that have outlived its duration. Kept
     * ones stay, unless they were deleted too.
     */
    public function scopeExpired(Builder $query, \DateTimeInterface $startedAt, int $duration): void
    {
        $query->where(function (Builder $query): void {
            $query->whereNull('kept_at')
                ->orWhere(function (Builder $query): void {
                    $query->whereNotNull('kept_at')
                        ->where(function (Builder $query): void {
                            $query->whereNotNull('deleted_at')
                                ->orWhereHas('actions', fn (Builder $actions) => $actions->scopes(['deletions']));
                        });
                });
        })
            ->where('created_at', '>', $startedAt)
            // Include the boundary second. The job's age check has subsecond precision.
            ->where('created_at', '<=', now()->subSeconds($duration));
    }

    public function scopeWhereIsNotOwnedBy($query, Model|Authenticatable $user)
    {
        return $query->whereDoesntHave('participant', function ($q) use ($user) {
            $q->whereParticipantable($user);
        });
    }

    /**
     * Delete for
     * This will delete the message only for the auth user meaning other participants will be able to see it
     *
     * @return bool|null
     */
    public function deleteFor(Model|Authenticatable $user)
    {
        $conversation = $this->conversation;

        // Make sure auth belongs to conversation for this message
        abort_unless($user->belongsToConversation($conversation), 403);

        // If conversation is self, then delete permanently directly
        if ($conversation->isSelf()) {
            return $this->forceDelete();
        }

        // Resolve this user's participant in the conversation
        $actorParticipant = $conversation->participant($user);

        abort_unless($actorParticipant != null, 403, __('wirechat::errors.you_not_in_conversation'));

        $action = $this->actions()->create([
            'actor_id' => $actorParticipant->getKey(),
            'actor_type' => $actorParticipant->getMorphClass(),
            'type' => Actions::DELETE,
        ]);

        if (! $action->exists) {
            return false;
        }

        // If it's a private conversation (only 2 participants), check if both deleted the message.
        // While a request is pending the recipient is not a participant yet and has not deleted anything.
        if ($conversation->isPrivate() && ! $conversation->pendingMessageRequests()->exists()) {
            $conversation->load('participants');

            $deletedByBothParticipants = true;

            foreach ($conversation->participants as $participant) {
                $deletedByBothParticipants = $deletedByBothParticipants &&
                    $this->actions()
                        ->whereActor($participant)
                        ->deletions()
                        ->exists();
            }

            if ($deletedByBothParticipants) {
                return $this->forceDelete();
            }
        }

        return null;
    }

    /**
     * Deleting message for everyone   */
    public function deleteForEveryone(Model $user): void
    {

        $conversation = $this->conversation;
        $participant = $conversation->participant($user);
        $message = $this;

        // Make sure auth belongs to conversation for this message
        abort_unless($user->belongsToConversation($conversation), 403, __('wirechat::errors.you_not_in_conversation'));

        // Own messages, any message for a group admin, and in a private chat whatever the panel allows.
        abort_unless($message->ownedBy($user)
            || ($conversation->isGroup() ? (bool) $participant?->isAdmin() : $conversation->allowsDeletingPeerMessages($user)), 403, __('wirechat::errors.cannot_delete_message'));

        // if message has reply then only-soft delete it
        if ($message->hasReply()) {
            $message->delete();
        } else {

            $message->forceDelete();
        }

    }

    /** As long as Telegram's quotes may be. */
    public const int QUOTE_LIMIT = 1024;

    /**
     * The part of this message's current text that a reply may quote, or null
     * when the text is not there. The offset, in characters, only picks between
     * several occurrences.
     *
     * @return array{text: string, offset: int}|null
     */
    public function findQuote(string $text, int $offset = 0): ?array
    {
        $body = str_replace("\r\n", "\n", (string) $this->body);
        $text = mb_substr(str_replace("\r\n", "\n", $text), 0, self::QUOTE_LIMIT);

        if (trim($text) === '' || $this->isTampered()) {
            return null;
        }

        $offset = max(0, min($offset, mb_strlen($body)));

        if (mb_substr($body, $offset, mb_strlen($text)) !== $text) {
            $offset = mb_strpos($body, $text);
        }

        return $offset === false ? null : ['text' => $text, 'offset' => $offset];
    }

    /**
     * The `meta` entry of a quote, encrypted like a body when bodies are.
     *
     * @param  array{text: string, offset: int}  $quote
     * @return array<string, mixed>
     */
    public static function quoteMeta(array $quote): array
    {
        $stored = WirechatEncryption::encryptStringForStorage($quote['text'], []);

        return ['quote' => ['text' => $stored['body'], 'offset' => $quote['offset'], 'meta' => $stored['meta'] ?? []]];
    }

    /**
     * What this reply quotes, as it was when it was sent: edits of the original
     * do not change it.
     *
     * @return array{text: string, offset: int}|null
     */
    public function quote(): ?array
    {
        $quote = is_array($this->meta) ? ($this->meta['quote'] ?? null) : null;

        if ($this->isTampered() || ! is_array($quote) || ! is_string($quote['text'] ?? null)) {
            return null;
        }

        $text = WirechatEncryption::decryptStringFromStorage($quote['text'], (array) ($quote['meta'] ?? []));

        return filled($text) ? ['text' => $text, 'offset' => (int) ($quote['offset'] ?? 0)] : null;
    }

    /**
     * Check if the message body contains only emojis.
     */
    public function isEmoji(): bool
    {
        if ($this->body == null) {
            return false;
        }

        // Use the isEmoji helper method to check if the message body contains only emojis
        return Helper::isEmoji($this->body);
    }

    public function groupInvitePreview(Panel|string|null $panel = null): ?array
    {
        $resolvedPanel = $panel instanceof Panel
            ? $panel
            : Wirechat::getPanel($panel ?: Wirechat::currentPanel()?->getId());

        if (! $resolvedPanel) {
            return null;
        }

        $token = $this->extractGroupInviteToken($resolvedPanel);

        if (! $token) {
            return null;
        }

        $lookups = app(InviteLookups::class);
        $lookups->loadPreviews($resolvedPanel, [$token]);

        return $lookups->previews["{$resolvedPanel->getId()}:{$token}"];
    }

    /** @param  iterable<Message>  $messages */
    public static function preloadGroupInvitePreviews(iterable $messages, Panel $panel): void
    {
        $tokens = [];
        foreach ($messages as $message) {
            if ($message::class !== self::class
                && (new \ReflectionMethod($message, 'groupInvitePreview'))->getDeclaringClass()->getName() !== self::class) {
                continue;
            }
            $token = $message->extractGroupInviteToken($panel);
            if ($token !== null) {
                $tokens[] = $token;
            }
        }

        if ($tokens !== []) {
            app(InviteLookups::class)->loadPreviews($panel, $tokens);
        }
    }

    public function isGroupInviteLink(string $link, Panel|string|null $panel = null): bool
    {
        $resolvedPanel = $panel instanceof Panel
            ? $panel
            : Wirechat::getPanel($panel ?: Wirechat::currentPanel()?->getId());

        if (! $resolvedPanel) {
            return false;
        }

        return $this->matchesGroupInviteRoute($resolvedPanel, $link);
    }

    protected function extractGroupInviteToken(Panel $panel): ?string
    {
        $body = trim((string) $this->body);

        if ($body === '') {
            return null;
        }

        $cacheKey = "{$panel->getId()}:{$this->getKey()}:".md5($body);

        $lookups = app(InviteLookups::class);

        if (array_key_exists($cacheKey, $lookups->tokens)) {
            return $lookups->tokens[$cacheKey];
        }

        return $lookups->tokens[$cacheKey] = $this->extractGroupInviteTokenFromText($panel, $body);
    }

    protected function extractGroupInviteTokenFromText(Panel $panel, string $text): ?string
    {
        $text = trim($text);

        if ($text === '') {
            return null;
        }

        $placeholder = 'WIRECHAT_INVITE_TOKEN';

        $patterns = $this->groupInviteRoutePatterns($panel, $placeholder);

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                return $matches['token'] ?? null;
            }
        }

        return null;
    }

    protected function matchesGroupInviteRoute(Panel $panel, string $text): bool
    {
        $text = trim($text);

        if ($text === '') {
            return false;
        }

        $placeholder = 'WIRECHAT_INVITE_TOKEN';

        $patterns = $this->groupInviteRoutePatterns($panel, $placeholder, '[^\s/?#]+');

        return array_any($patterns, preg_match(?, $text));
    }

    protected function groupInviteRoutePatterns(Panel $panel, string $placeholder, string $tokenPattern = '[A-Za-z0-9]{10,255}'): array
    {
        $routes = array_filter([
            $panel->inviteRouteIfRegistered($placeholder),
            $panel->inviteRouteIfRegistered($placeholder, false),
            $this->panelInvitePath($panel, $placeholder),
        ]);

        return array_unique(array_filter(array_map(
            fn (string $route): ?string => $this->inviteRoutePattern($route, $placeholder, $tokenPattern),
            $routes
        )));
    }

    protected function panelInvitePath(Panel $panel, string $placeholder): string
    {
        $prefix = $panel->getRoutePrefix();

        return '/'.trim($prefix === '' ? "invites/{$placeholder}" : "{$prefix}/invites/{$placeholder}", '/');
    }

    protected function inviteRoutePattern(string $route, string $placeholder, string $tokenPattern = '[A-Za-z0-9]{10,255}'): ?string
    {
        $path = parse_url($route, PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return null;
        }

        $escapedPath = preg_quote($path, '~');
        $escapedPlaceholder = preg_quote($placeholder, '~');
        $resolvedPathPattern = str_replace($escapedPlaceholder, "(?P<token>{$tokenPattern})", $escapedPath);

        return "~(?:https?://[^\\s]+)?{$resolvedPathPattern}(?:\\?[^\s]*)?(?=$|\\s)~";
    }

    /** Not deleted, for queries without the model's own scopes. @param Builder<Message> $query */
    public function scopeKept(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('deleted_at'));
    }
}
