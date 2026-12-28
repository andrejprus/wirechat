<?php

namespace Wirechat\Wirechat\Models;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Database\Factories\ParticipantFactory;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Events\ConversationAccessRevoked;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedActionScope;
use Wirechat\Wirechat\Support\LiveUpdates;
use Wirechat\Wirechat\Support\MorphPairs;
use Wirechat\Wirechat\Support\WriteTransaction;
use Wirechat\Wirechat\Traits\Actionable;
use Wirechat\Wirechat\Traits\Actor;

/**
 * @property int $id
 * @property int $conversation_id
 * @property ParticipantRole $role
 * @property int $participantable_id
 * @property string $participantable_type
 * @property Carbon|null $exited_at
 * @property Carbon|null $last_active_at
 * @property Carbon|null $conversation_cleared_at
 * @property Carbon|null $conversation_deleted_at
 * @property Carbon|null $conversation_read_at
 * @property Carbon|null $muted_until
 * @property Carbon|null $marked_unread_at
 * @property Carbon|null $archived_at
 * @property int|null $reply_dismissed_id
 * @property Carbon|null $unarchived_at
 * @property Carbon|null $drafted_at
 * @property array<string, mixed>|null $meta
 * @property string|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Action> $actions
 * @property-read int|null $actions_count
 * @property-read Conversation $conversation
 * @property-read Model|\Eloquent $participantable
 *
 * @method static Builder|Participant newModelQuery()
 * @method static Builder|Participant newQuery()
 * @method static Builder|Participant query()
 * @method static Builder|Participant whereConversationClearedAt($value)
 * @method static Builder|Participant whereConversationDeletedAt($value)
 * @method static Builder|Participant whereConversationId($value)
 * @method static Builder|Participant whereConversationReadAt($value)
 * @method static Builder|Participant whereCreatedAt($value)
 * @method static Builder|Participant whereDeletedAt($value)
 * @method static Builder|Participant whereExitedAt($value)
 * @method static Builder|Participant whereId($value)
 * @method static Builder|Participant whereLastActiveAt($value)
 * @method static Builder|Participant whereParticipantable(\Illuminate\Database\Eloquent\Model $model)
 * @method static Builder|Participant whereParticipantableId($value)
 * @method static Builder|Participant whereParticipantableType($value)
 * @method static Builder|Participant whereRole($value)
 * @method static Builder|Participant whereUpdatedAt($value)
 * @method static Builder|Participant withExited()
 * @method static Builder|Participant withoutParticipantable(\Illuminate\Database\Eloquent\Model|\Illuminate\Contracts\Auth\Authenticatable $user)
 *
 * @mixin \Eloquent
 */
class Participant extends Model
{
    use Actionable;
    use Actor;
    use HasFactory;

    private const Closure WITHOUT_EXITED = static function (Builder $query): void {
        $query->whereNull('exited_at');
    };

    #[\Override]
    protected $fillable = [
        'conversation_id',
        'participantable_id',
        'participantable_type',
        'role',
        'exited_at',
        'conversation_deleted_at',
        'conversation_cleared_at',
        'conversation_read_at',
        'last_active_at',
        'meta',
    ];

    #[\Override]
    protected $casts = [
        'role' => ParticipantRole::class,
        'exited_at' => 'datetime',
        'conversation_deleted_at' => 'datetime',
        'conversation_cleared_at' => 'datetime',
        'conversation_read_at' => 'datetime',
        'last_active_at' => 'datetime',
        'muted_until' => 'datetime',
        'marked_unread_at' => 'datetime',
        'archived_at' => 'datetime',
        'unarchived_at' => 'datetime',
        'drafted_at' => 'datetime',
        'meta' => 'array',
    ];

    /** Nobody's business but the member's own. */
    #[\Override]
    protected $hidden = ['muted_until', 'marked_unread_at', 'archived_at', 'reply_dismissed_id', 'unarchived_at', 'drafted_at'];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('participants');

        parent::__construct($attributes);
    }

    /**
     * Scope to exclude exited participants by default.
     */
    #[\Override]
    protected static function booted()
    {
        static::addGlobalScope('withoutExited', self::WITHOUT_EXITED);

        static::addGlobalScope(WithoutRemovedActionScope::class);

        static::created(fn (self $participant) => app(LiveUpdates::class)->membership($participant));

        // Only what others see: read and activity timestamps change on every visit.
        static::updated(function (self $participant): void {
            if ($participant->wasChanged(['role', 'exited_at'])) {
                app(LiveUpdates::class)->membership($participant, $participant->wasChanged('exited_at'));
            }

            if ($participant->wasChanged('exited_at') && $participant->exited_at !== null) {
                ConversationAccessRevoked::for($participant);
            }
        });

        // The database removes the messages with their author, without model events:
        // what hangs on them by a morph column has to go first.
        static::deleting(function ($participant) {
            $message = Wirechat::messageModel();
            $ids = $message->newQueryWithoutScopes()->where('participant_id', $participant->getKey())->select($message->getQualifiedKeyName());

            Wirechat::attachmentModelClass()::query()
                ->where('attachable_type', $message->getMorphClass())
                ->whereIn('attachable_id', $ids)
                ->eachById(fn ($attachment) => $attachment->delete());

            Wirechat::actionModelClass()::query()
                ->where('actionable_type', $message->getMorphClass())
                ->whereIn('actionable_id', $ids)
                ->delete();
        });

        // listen to deleted
        static::deleted(function ($participant) {
            app(LiveUpdates::class)->membership($participant);
            ConversationAccessRevoked::for($participant);

            // Delete reads
            // Use a DB transaction to ensure atomicity
            DB::transaction(function () use ($participant) {
                // Delete associated actions (polymorphic actionable relation)
                $participant->actions()->delete();
            });
        });
    }

    /**
     * since you have a non-standard namespace;
     * the resolver cannot guess the correct namespace for your Factory class.
     * so we exlicilty tell it the correct namespace
     *
     * @return ParticipantFactory
     */
    protected static function newFactory()
    {
        return ParticipantFactory::new();
    }

    /**
     * Polymorphic relation to the participantable model.
     *
     * @return MorphTo<Model,covariant $this>
     */
    public function participantable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Wirechat::messageModelClass(), 'participant_id');
    }

    /**
     * Newest message of this participant in the order of the history: by `created_at`, then by key.
     *
     * @return HasOne<Message, $this>
     */
    public function latestMessage()
    {
        return $this->hasOne(Wirechat::messageModelClass(), 'participant_id')->ofMany(['created_at' => 'max', 'id' => 'max']);
    }

    /**
     * Scope for filtering by participantable model.
     *
     * @param  Builder<Model>  $query
     */
    public function scopeWhereParticipantable(Builder $query, Model|Authenticatable $model): void
    {
        MorphPairs::one($query, $model, 'participantable');
    }

    public function scopeOwners(Builder $query): void
    {
        $query->where('role', ParticipantRole::OWNER);
    }

    public function scopeExceptOwners(Builder $query): void
    {
        $query->where('role', '!=', ParticipantRole::OWNER);
    }

    /** Who left, was removed or was banned. Needs the global scopes off. */
    public function scopePast(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->whereNotNull('exited_at')
                ->orWhereHas('actions', fn (Builder $actions) => $actions->scopes(['membershipEnding']));
        });
    }

    /** Needs the global scopes off. */
    public function scopeBanned(Builder $query): void
    {
        $query->whereHas('actions', fn (Builder $actions) => $actions->scopes(['bans']));
    }

    public function scopeReadSince(Builder $query, \DateTimeInterface $since): void
    {
        $query->where('conversation_read_at', '>=', $since);
    }

    /** Never cleared or deleted the chat. */
    public function scopeNotClearedOrDeleted(Builder $query): void
    {
        $query->whereNull('conversation_cleared_at')->whereNull('conversation_deleted_at');
    }

    /**
     * The marker is not set, or is older than the column of the outer query.
     *
     * @param  'conversation_cleared_at'|'conversation_deleted_at'  $marker
     */
    public function scopeUnmarkedSince(Builder $query, string $marker, string $column): void
    {
        $query->where(fn (Builder $query) => $query->whereNull($marker)->orWhereColumn($marker, '<', $column));
    }

    /** @internal A host can replace a scope under the same name or introduce a join. */
    public function usesStandardMembershipScopes(): bool
    {
        $scopes = $this->getGlobalScopes();

        return static::class === self::class && count($scopes) === 2
            && ($scopes['withoutExited'] ?? null) === self::WITHOUT_EXITED
            && isset($scopes[WithoutRemovedActionScope::class])
            && $scopes[WithoutRemovedActionScope::class]::class === WithoutRemovedActionScope::class;
    }

    /**
     * Remove the "withoutExited" global scope to include exited participants.
     *
     * @param  Builder<Participant>  $query
     */
    public function scopeWithExited(Builder $query): void
    {
        $query->withoutGlobalScope('withoutExited');
    }

    /**
     * Get the conversation this participant belongs to.
     *
     * @return BelongsTo<Conversation, covariant $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Wirechat::conversationModelClass());
    }

    /**
     * Check if participant is admin
     **/
    public function isAdmin(): bool
    {
        return $this->role === ParticipantRole::OWNER || $this->role === ParticipantRole::ADMIN;
    }

    /**
     * Check if participant is owner of conversation
     **/
    public function isOwner(): bool
    {

        return $this->role === ParticipantRole::OWNER;
    }

    /**
     * Mark the participant as exited from the conversation.
     */
    public function exitConversation(): bool
    {
        return WriteTransaction::run($this->conversation, function (): bool {
            // What another request wrote since this model was read.
            $this->refresh();

            // make sure conversation is not private
            abort_if($this->conversation->isPrivate(), 403, __('wirechat::errors.private_no_exit'));

            // make sure owner if group cannot be removed from chat
            abort_if($this->isOwner(), 403, __('wirechat::errors.owner_cannot_exit'));

            // update Role to Participant
            $this->role = ParticipantRole::PARTICIPANT;
            $this->save();

            if (! $this->hasExited()) {
                $this->exited_at = now();

                return $this->save();
            }

            return false; // Already exited or conversation mismatch
        });
    }

    /**
     * Check if the participant has exited the conversation.
     */
    public function hasExited(): bool
    {
        return $this->exited_at != null;
    }

    /**
     * check if participant was removed by admin
     */
    public function isRemovedByAdmin(): bool
    {
        return $this->removedByAdminAction() !== null;
    }

    public function removedByAdminAction(): ?Action
    {
        return $this->latestActionOfType(Actions::REMOVED_BY_ADMIN);
    }

    public function isBannedByAdmin(): bool
    {
        return $this->bannedByAdminAction() !== null;
    }

    public function bannedByAdminAction(): ?Action
    {
        if ($this->relationLoaded('actions')) {
            /** @var ?Action $action */
            $action = $this->actions
                ->filter(function (Action $action): bool {
                    return in_array($action->type->value, Actions::bannedValues(), true);
                })
                ->sortByDesc('id')
                ->first();

            return $action;
        }

        /** @var ?Action $action */
        $action = $this->actions()
            ->bans()
            ->latest('id')
            ->first();

        return $action;
    }

    /**
     * @deprecated Use isBannedByAdmin() instead.
     */
    public function isBlockedByAdmin(): bool
    {
        return $this->isBannedByAdmin();
    }

    /**
     * @deprecated Use bannedByAdminAction() instead.
     */
    public function blockedByAdminAction(): ?Action
    {
        return $this->bannedByAdminAction();
    }

    public function latestActionOfType(Actions $type): ?Action
    {
        if ($this->relationLoaded('actions')) {
            /** @var ?Action $action */
            $action = $this->actions
                ->filter(fn (Action $action): bool => $this->actionMatchesType($action, $type))
                ->sortByDesc('id')
                ->first();

            return $action;
        }

        /** @var ?Action $action */
        $action = $this->actions()
            ->ofType($type)
            ->latest('id')
            ->first();

        return $action;
    }

    protected function actionMatchesType(Action $action, Actions $type): bool
    {
        return $action->type === $type;
    }

    protected function forgetLoadedActions(): void
    {
        $this->unsetRelation('actions');
    }

    /**
     * Remove a participant and log the action if not already logged.
     */
    public function removeByAdmin(Model|Authenticatable $admin): void
    {
        WriteTransaction::run($this->conversation, function () use ($admin): void {
            // What another request wrote since this model was read.
            $this->refresh();

            // Resolve admin as participant in this conversation
            $adminParticipant = $this->conversation->participant($admin);

            if (! $adminParticipant) {
                // admin does not belong to this conversation as a participant
                return;
            }

            // Check if a remove action already exists for this participant
            $exists = Wirechat::actionModelClass()::forActionable($this) // 🔁 match create()
                ->removedByAdmin()
                ->whereActor($adminParticipant)
                ->exists();

            if (! $exists) {
                Wirechat::actionModelClass()::create([
                    'actionable_id' => $this->getKey(),
                    'actionable_type' => $this->getMorphClass(),
                    'actor_id' => $adminParticipant->getKey(),
                    'actor_type' => $adminParticipant->getMorphClass(),
                    'type' => Actions::REMOVED_BY_ADMIN,
                ]);

                app(LiveUpdates::class)->membership($this);
                ConversationAccessRevoked::for($this);
            }

            // downgrade role to normal participant
            $this->role = ParticipantRole::PARTICIPANT;
            $this->save();
            $this->forgetLoadedActions();
        });
    }

    public function banByAdmin(Model|Authenticatable $admin): void
    {
        WriteTransaction::run($this->conversation, function () use ($admin): void {
            // What another request wrote since this model was read.
            $this->refresh();

            $this->removeByAdmin($admin);

            $adminParticipant = $this->conversation->participant($admin);

            if (! $adminParticipant) {
                return;
            }

            $exists = Wirechat::actionModelClass()::forActionable($this)
                ->bans()
                ->whereActor($adminParticipant)
                ->exists();

            if (! $exists) {
                Wirechat::actionModelClass()::create([
                    'actionable_id' => $this->getKey(),
                    'actionable_type' => $this->getMorphClass(),
                    'actor_id' => $adminParticipant->getKey(),
                    'actor_type' => $adminParticipant->getMorphClass(),
                    'type' => Actions::BANNED_BY_ADMIN,
                ]);

                app(LiveUpdates::class)->membership($this);
            }

            $this->forgetLoadedActions();
        });
    }

    /**
     * @deprecated Use banByAdmin() instead.
     */
    public function blockByAdmin(Model|Authenticatable $admin): void
    {
        $this->banByAdmin($admin);
    }

    public function liftBanByAdmin(): void
    {
        WriteTransaction::run($this->conversation, function (): void {
            // What another request wrote since this model was read.
            $this->refresh();

            if (! $this->hasExited()) {
                $this->forceFill([
                    'role' => ParticipantRole::PARTICIPANT,
                    'exited_at' => now(),
                ])->save();
            }

            $this->actions()
                ->bans()
                ->delete();

            app(LiveUpdates::class)->membership($this, joinedOrLeft: false);

            $this->forgetLoadedActions();
        });
    }

    /**
     * @deprecated Use liftBanByAdmin() instead.
     */
    public function liftBlockByAdmin(): void
    {
        $this->liftBanByAdmin();
    }

    public function pastMembershipReason(): ?string
    {
        if ($this->isBlockedByAdmin()) {
            return 'blocked';
        }

        if ($this->isRemovedByAdmin()) {
            return 'removed';
        }

        if ($this->hasExited()) {
            return 'left';
        }

        return null;
    }

    public function pastMembershipAt()
    {
        if ($this->isBlockedByAdmin()) {
            return $this->blockedByAdminAction()?->created_at;
        }

        if ($this->isRemovedByAdmin()) {
            return $this->removedByAdminAction()?->created_at;
        }

        return $this->exited_at;
    }

    /**
     * Check if the user has deleted the conversation and if the deletion is still valid.
     *
     * This method checks if the user has marked the conversation as deleted by looking at the `conversation_deleted_at` timestamp.
     * Optionally, it can check if the deletion is still valid by comparing the deletion time with the last update time of the conversation.
     *
     * - If `$checkDeletionExpired` is true, the method checks if the deletion is still valid. A deletion is considered expired
     *   if the conversation has been updated after the user deleted it (e.g., new messages).
     * - If `$checkDeletionExpired` is false, it only checks if the conversation has been deleted, regardless of updates.
     *
     * @param  bool  $checkDeletionExpired  Whether to check if the deletion is still valid.
     * @return bool True if the conversation is deleted (and valid if `$checkDeletionExpired` is true), false otherwise.
     */
    public function hasDeletedConversation(bool $checkDeletionExpired = false): bool
    {
        // If no deletion timestamp is set, the conversation isn't deleted
        if ($this->conversation_deleted_at === null) {
            return false;
        }

        // loadMissing Conversation
        $this->loadMissing('conversation');

        // Get the latest updated_at timestamp for the conversation
        $conversation = $this->conversation;

        // Expited conversation means hasDeletedConversation should return FALSE
        if ($checkDeletionExpired) {
            // Check if the deletion timestamp is older than the last update timestamp (i.e., check if deletion is expired)
            return $conversation->updated_at > $this->conversation_deleted_at ? false : true;
        }

        // If not checking expiration, simply return true if the conversation is marked as deleted
        return true;
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithoutParticipantable($query, Model|Authenticatable $user): Builder
    {

        return $query->where(function ($query) use ($user) {
            $query->where('participantable_id', '<>', $user->getKey())
                ->orWhere('participantable_type', '<>', $user->getMorphClass());
        });
    }

    public function isParticipantable(Model|Authenticatable|null $user): bool
    {
        if (! $user instanceof Model) {
            return false;
        }

        $key = $user->getKey();

        return $key !== null && (string) $this->participantable_id === (string) $key
            && $this->participantable_type === $user->getMorphClass();
    }

    /** Has not left. @param Builder<Participant> $query */
    public function scopeStaying(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('exited_at'));
    }

    /** @param Builder<Participant> $query */
    public function scopeExited(Builder $query): void
    {
        $query->whereNotNull($query->qualifyColumn('exited_at'));
    }
}
