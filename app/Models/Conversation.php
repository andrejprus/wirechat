<?php

namespace Wirechat\Wirechat\Models;

use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Concerns\HasDynamicIds;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Queries\UnreadMessages;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Services\CountryRestrictions;
use Wirechat\Wirechat\Services\MembershipMessages;
use Wirechat\Wirechat\Services\MessageReceipts;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\LiveUpdates;
use Wirechat\Wirechat\Support\MessageDelivery;
use Wirechat\Wirechat\Support\WriteTransaction;
use Wirechat\Wirechat\Traits\Actionable;

/**
 * @property int $id
 * @property ConversationType $type Private is 1-1 , group or channel
 * @property \Illuminate\Support\Carbon|null $disappearing_started_at
 * @property int|null $disappearing_duration
 * @property array<string, mixed>|null $meta
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property Participant|null $auth_participant
 * @property Participant|null $peer_participant
 * @property-read EloquentCollection<int, Action> $actions
 * @property-read int|null $actions_count
 * @property-read Group|null $group
 * @property-read Message|null $lastMessage
 * @property-read EloquentCollection<int, MessageRequest> $messageRequests
 * @property-read EloquentCollection<int, Message> $messages
 * @property-read int|null $messages_count
 * @property-read EloquentCollection<int, Participant> $participants
 * @property-read int|null $participants_count
 *
 * @method static Builder|Conversation newModelQuery()
 * @method static Builder|Conversation newQuery()
 * @method static Builder|Conversation query()
 * @method static Builder|Conversation whereCreatedAt($value)
 * @method static Builder|Conversation whereDisappearingDuration($value)
 * @method static Builder|Conversation whereDisappearingStartedAt($value)
 * @method static Builder|Conversation whereHasParticipant($userId, $userType)
 * @method static Builder|Conversation whereId($value)
 * @method static Builder|Conversation whereType($value)
 * @method static Builder|Conversation whereUpdatedAt($value)
 * @method static Builder withDeleted()
 * @method static Builder|Conversation withoutCleared()
 * @method static \Illuminate\Database\Eloquent\Builder<static> withoutDeleted()
 * @method static \Illuminate\Database\Eloquent\Builder<static> withoutBlanks()
 */
class Conversation extends Model
{
    use Actionable;
    use HasDynamicIds;
    use HasFactory;

    private const string LAST_MESSAGE_ID = 'wirechat_last_message_id';

    #[\Override]
    protected $fillable = [
        'disappearing_started_at',
        'disappearing_duration',
        'meta',
    ];

    #[\Override]
    protected $casts = [
        'type' => ConversationType::class,
        'updated_at' => 'datetime',
        'disappearing_started_at' => 'datetime',
        'meta' => 'array',
    ];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('conversations');

        parent::__construct($attributes);
    }

    #[\Override]
    protected static function booted(): void
    {
        // Attachments need model events to remove their files. This runs before
        // the delete because the database may cascade the messages away with it.
        static::deleting(function ($conversation) {
            $message = Wirechat::messageModel();

            Wirechat::attachmentModelClass()::query()
                ->where('attachable_type', $message->getMorphClass())
                ->whereIn('attachable_id', $conversation->messages()->withoutGlobalScopes()->select($message->getQualifiedKeyName()))
                ->eachById(fn ($attachment) => $attachment->delete());

            // Actions have no foreign key, and no model event fires for the rows removed below.
            foreach ([
                [$message, $conversation->messages()],
                [new (Wirechat::participantModelClass()), $conversation->participants()],
            ] as [$model, $records]) {
                Wirechat::actionModelClass()::query()
                    ->where('actionable_type', $model->getMorphClass())
                    ->whereIn('actionable_id', $records->withoutGlobalScopes()->select($model->getQualifiedKeyName()))
                    ->delete();
            }
        });

        static::created(fn (self $conversation) => app(LiveUpdates::class)->conversationCreated($conversation->getKey(), $conversation->isGroup()));

        // DELETED event
        static::deleted(function ($conversation) {

            // Use a DB transaction to ensure atomicity
            DB::transaction(function () use ($conversation) {

                // Delete associated participants
                $conversation->participants()->withoutGlobalScopes()->forceDelete();

                // Use a DB transaction to ensure atomicity

                // Delete associated messages
                $conversation->messages()?->withoutGlobalScopes()?->forceDelete();

                $conversation->actions()->delete();

                // Delete the group as a model, so that its cover, invite links and join requests go too.
                $conversation->group()->first()?->delete();
            });
        });
    }

    /**
     * Define a relationship to fetch participants for this conversation.
     *
     * @return HasMany<Participant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(Wirechat::participantModelClass(), 'conversation_id', 'id');
    }

    /**
     * Retrieve the participant model for a given user in the conversation.
     *
     * If participants are already loaded, it fetches from the collection.
     * Otherwise, it queries dynamically via the `participants()` relationship.
     *
     * @param  Model|Authenticatable  $user  The user instance.
     * @param  bool  $withoutGlobalScopes  Whether to ignore global scopes in the query.
     * @return Participant|null The corresponding participant or null if not found.
     */
    public function participant(Model|Authenticatable $user, bool $withoutGlobalScopes = false): ?Participant
    {
        // A loaded relation cannot drop scopes, so that needs a query.
        if ($this->relationLoaded('participants') && ! $withoutGlobalScopes) {
            return $this->participants->first(fn (Participant $member) => $member->isParticipantable($user));
        }

        $query = $this->participants();
        if ($withoutGlobalScopes) {
            $query = $query->withoutGlobalScopes();
        }

        /**
         * @var Participant|null $participant
         * */
        $participant = $query->whereParticipantable($user)->first();

        return $participant;
    }

    /**
     * Add a new participant to the conversation.
     *
     * @param  Model  $user  the creator of group
     * @param  ParticipantRole  $role  enum to assign to member
     * @param  bool  $undoAdminRemovalAction  If the user was recently removed by admin, allow re-adding.
     */
    public function addParticipant(Model $user, ParticipantRole $role = ParticipantRole::PARTICIPANT, bool $undoAdminRemovalAction = false, Model|Authenticatable|null $reviewedBy = null): Participant
    {
        return WriteTransaction::run(
            $this,
            fn (): Participant => $this->insertParticipant($user, $role, $undoAdminRemovalAction, $reviewedBy)
        );
    }

    /**
     * Take an admin's removal back. The place was the member's own, so a group
     * that held more than its limit with them takes them again, while a place
     * taken since is not given twice. Everything else addParticipant() checks still holds.
     *
     * @param  int  $heldBefore  how many members the group may hold once they are back
     */
    public function restoreRemovedParticipant(Model $user, int $heldBefore = 0): Participant
    {
        abort_unless($this->participant($user, withoutGlobalScopes: true)?->isRemovedByAdmin() === true, 409);

        return $this->whileHolding($heldBefore, fn (): Participant => $this->addParticipant($user, undoAdminRemovalAction: true));
    }

    /** Whether restoreRemovedParticipant() still has a place to give. */
    public function hasPlaceToRestore(int $heldBefore): bool
    {
        return $this->whileHolding($heldBefore, fn (): bool => ! $this->isGroupFull());
    }

    /** What the group may hold while a removal is taken back; 0 otherwise. */
    private int $heldBefore = 0;

    /**
     * @template TReturn
     *
     * @param  \Closure(): TReturn  $operation
     * @return TReturn
     */
    private function whileHolding(int $heldBefore, \Closure $operation): mixed
    {
        $this->heldBefore = $heldBefore;

        try {
            return $operation();
        } finally {
            $this->heldBefore = 0;
        }
    }

    /**
     * Refuse another member once the group has reached the panel's limit.
     * The SQLite write lock is held until the surrounding transaction ends,
     * so two members cannot take the last place at the same time.
     */
    protected function ensureGroupHasRoom(): void
    {
        if ($this->isGroupFull()) {
            abort(422, __('wirechat::chat.group.add_members.messages.members_limit_error', ['count' => $this->groupMemberLimit()]));
        }
    }

    /** Whether the group takes no further member: what joining and adding refuse. */
    public function isGroupFull(): bool
    {
        $limit = $this->groupMemberLimit();

        return $limit !== null && $this->participants()->count() >= $limit;
    }

    /** The most members of this group on the current panel; null without a limit. */
    private function groupMemberLimit(): ?int
    {
        if (! $this->isGroup()) {
            return null;
        }

        $limit = app(PanelRegistry::class)->getCurrent()?->getMaxGroupMembersFor($this);
        // A removal taken back may fill the group to what it held with that member.
        $limit = $limit === null ? null : max($limit, $this->heldBefore);

        if (app(SecretChats::class)->isSecret($this->getKey())) {
            $limit = min($limit ?? SecretChats::MAX_MEMBERS, SecretChats::MAX_MEMBERS);
        }

        return $limit;
    }

    /** Refuse an account that the countries or the minimum age of the group keep out. */
    protected function ensureGroupAdmits(Model|Authenticatable $user): void
    {
        $countries = app(CountryRestrictions::class);
        $ages = app(AgeRestrictions::class);

        if (! $this->isGroup() || (! $countries->enabled() && ! $ages->enabled())) {
            return;
        }

        // Read again inside the write transaction: a loaded relation may be old.
        $group = Wirechat::groupModelClass()::query()->where('conversation_id', $this->getKey())->useWritePdo()->first();

        if ($countries->enabled()) {
            $countries->ensureAdmits($group, $user);
        }

        if ($ages->enabled()) {
            $ages->ensureAdmits($group, $user);
        }
    }

    /** Whoever reads an encrypted group was added by one of its own admins: no link, request or panel adds anybody. */
    private function ensureAddedByGroupAdmin(): void
    {
        if (! app(SecretChats::class)->isGroup($this->getKey())) {
            return;
        }

        $actor = auth()->user();
        abort_unless(! $this->joining && $actor instanceof Model && $this->participant($actor)?->isAdmin(), 403, __('wirechat::secret.admins_add'));
    }

    private function insertParticipant(Model $user, ParticipantRole $role, bool $undoAdminRemovalAction, Model|Authenticatable|null $reviewedBy): Participant
    {
        $this->ensureAddedByGroupAdmin();

        /** @var Participant|null $participant */
        $participant = $this->participants()
            ->withoutGlobalScopes()
            ->whereParticipantable($user)
            ->first();

        // Check if the participant already exists (with or without global scopes)
        if ($participant) {
            abort_if(
                $participant->isBannedByAdmin(),
                403,
                __('wirechat::errors.add_banned_by_admin', ['member' => $user->wirechat_name])
            );

            // Abort if the participant exited themselves
            abort_if(
                $participant->hasExited(),
                403,
                __('wirechat::errors.add_left_sentence', ['member' => $user->wirechat_name])
            );

            // Check if the participant was removed by an admin or owner
            if ($participant->isRemovedByAdmin()) {
                // Abort if undoAdminRemovalAction is not true
                abort_if(
                    ! $undoAdminRemovalAction,
                    403,
                    __('wirechat::errors.add_removed_by_admin', ['member' => $user->wirechat_name])
                );

                // If undoAdminRemovalAction is true, remove admin removal actions and return the participant
                $this->ensureGroupAdmits($user);
                $this->ensureGroupHasRoom();

                $participant->actions()
                    ->removedByAdmin()
                    ->delete();

                app(LiveUpdates::class)->membership($participant);
                $request = $this->group?->acceptPendingJoinRequest($user, $reviewedBy, true);
                $this->announceArrival($participant, $user, $reviewedBy, requested: $request !== null, returning: true);

                return $participant;
            }

            // Abort if the participant is already in the group and has not exited
            abort(422, __('wirechat::errors.already_participant'));
        }

        // Validate participant limits for private or self conversations
        if ($this->isPrivate()) {
            abort_if(
                $this->participants()->count() >= 2,
                422,
                __('wirechat::errors.private_two_only')
            );
        }

        if ($this->isSelf()) {
            abort_if(
                $this->participants()->count() >= 1,
                422,
                __('wirechat::errors.self_one_only')
            );
        }

        $this->ensureGroupAdmits($user);
        $this->ensureGroupHasRoom();

        /** @var Participant|null $participant */
        $participant = $this->participants()->create([
            'participantable_id' => $user->getKey(),
            'participantable_type' => $user->getMorphClass(),
            'role' => $role,
        ]);

        $request = $this->group?->acceptPendingJoinRequest($user, $reviewedBy, true);
        $this->announceArrival($participant, $user, $reviewedBy, requested: $request !== null, returning: false);

        return $participant;
    }

    /**
     * Join a group conversation via an invite.
     *
     * Allows users who previously exited or were removed by admins to re-join
     * themselves, while still keeping admin blocks enforced.
     */
    public function join(Model|Authenticatable $user, Model|Authenticatable|null $reviewedBy = null): Participant
    {
        return WriteTransaction::run($this, fn (): Participant => $this->rejoinOrAdd($user, $reviewedBy));
    }

    /** As join(), for a public group the person found themselves: no invite link brought them. */
    public function joinPublicly(Model|Authenticatable $user): Participant
    {
        $this->joiningPublicly = true;

        try {
            return $this->join($user);
        } finally {
            $this->joiningPublicly = false;
        }
    }

    /** Set while somebody enters on their own, through join(). */
    private bool $joining = false;

    /** Set while that person found the group without an invite link. */
    private bool $joiningPublicly = false;

    /** Tell the group how a member arrived. Called once, by whichever path let them in. */
    private function announceArrival(Participant $member, Model|Authenticatable $user, Model|Authenticatable|null $reviewedBy, bool $requested, bool $returning): void
    {
        $messages = app(MembershipMessages::class);

        if (! $this->isGroup() || ! $messages->enabled()) {
            return;
        }

        $actor = $reviewedBy ?? auth()->user();
        $own = $actor instanceof Model && $user instanceof Model && $actor->is($user);
        $by = $actor instanceof Model && ! $own
            ? $this->participants()->withoutGlobalScopes()->whereParticipantable($actor)->first()
            : null;

        $messages->record($this, $member, match (true) {
            $this->joining && $reviewedBy !== null => 'approved',
            $this->joining => $returning ? 'rejoined' : ($this->joiningPublicly ? 'joined' : 'link'),
            $own => 'joined',
            $requested => 'approved',
            default => 'added',
        }, $by);
    }

    private function rejoinOrAdd(Model|Authenticatable $user, Model|Authenticatable|null $reviewedBy): Participant
    {
        abort_if($this->isPrivate() || $this->isSelf(), 403, __('wirechat::errors.invite_groups_only'));
        abort_if(app(SecretChats::class)->isGroup($this->getKey()), 403, __('wirechat::secret.admins_add'));

        /** @var Participant|null $participant */
        $participant = $this->participants()
            ->withoutGlobalScopes()
            ->whereParticipantable($user)
            ->first();

        if (! $participant) {
            $this->joining = true;

            try {
                return $this->addParticipant($user, reviewedBy: $reviewedBy);
            } finally {
                $this->joining = false;
            }
        }

        abort_if(
            $participant->isBannedByAdmin(),
            403,
            __('wirechat::errors.join_banned')
        );

        if ($participant->hasExited() || $participant->isRemovedByAdmin()) {
            $this->ensureGroupAdmits($user);
            $this->ensureGroupHasRoom();

            $participant->forceFill([
                'exited_at' => null,
                'role' => ParticipantRole::PARTICIPANT,
            ])->save();

            $participant->actions()
                ->removedByAdmin()
                ->delete();

            app(LiveUpdates::class)->membership($participant);

            $this->group?->acceptPendingJoinRequest($user, $reviewedBy, true);
            $this->joining = true;

            try {
                $this->announceArrival($participant, $user, $reviewedBy, requested: false, returning: true);
            } finally {
                $this->joining = false;
            }

            return $participant->refresh();
        }

        abort(422, __('wirechat::errors.already_participant'));
    }

    /**
     * Define a relationship to fetch messages for this conversation.
     *
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Wirechat::messageModelClass(), 'conversation_id');
    }

    /**
     * The newest message the viewer sees, in the order of the history: by
     * `created_at`, then by key. Imported messages can have a higher key than
     * newer ones.
     *
     * @return HasOne<Message, $this>
     */
    public function lastMessage(): HasOne
    {
        return $this->hasOne(Wirechat::messageModelClass(), 'conversation_id')->ofMany(['created_at' => 'max', 'id' => 'max']);
    }

    /**
     * Select what {@see self::loadLastMessages()} needs. The `lastMessage`
     * relation reads the whole history of each conversation; this looks from the
     * newest message backwards and stops at the first one the viewer sees.
     *
     * @param  Builder<static>  $query
     */
    public function scopeWithLastMessageId(Builder $query): void
    {
        if ($query->getModel()->overridesLastMessage()) {
            return;
        }

        $message = Wirechat::messageModel();

        $latest = $message->newQuery()
            ->select($message->getQualifiedKeyName())
            ->whereColumn($message->qualifyColumn('conversation_id'), $query->getModel()->getQualifiedKeyName());

        $query->addSelect([self::LAST_MESSAGE_ID => $latest
            ->orderByDesc($message->qualifyColumn($message->getCreatedAtColumn()))
            ->orderByDesc($message->getQualifiedKeyName())
            ->limit(1)]);
    }

    /**
     * Set `lastMessage`, with its sender, on the conversations. Those queried
     * with `withLastMessageId()` get it by key; the others, among them models
     * that override `lastMessage()`, have the relation loaded.
     *
     * @param  iterable<Conversation>  $conversations
     */
    public static function loadLastMessages(iterable $conversations): void
    {
        self::attachLastMessages($conversations)->loadMissing('participant.participantable');
    }

    /**
     * Resolve senders and direct-chat members together. Groups never need their
     * membership roster for a preview.
     *
     * @param  EloquentCollection<int, Conversation>  $conversations
     */
    public static function loadListPreviews(EloquentCollection $conversations): void
    {
        $direct = $conversations->reject(fn (self $chat) => $chat->isGroup());

        // Host relationships may have different constraints or select columns.
        if (static::class !== self::class || Wirechat::messageModelClass() !== Message::class
            || Wirechat::participantModelClass() !== Participant::class) {
            static::loadLastMessages($conversations);
            $direct->load(['participants.participantable', 'participants.actions']);

            return;
        }

        $messages = self::attachLastMessages($conversations);
        $direct->load('participants.actions');
        $members = new EloquentCollection($direct->flatMap(fn (self $chat) => $chat->participants->all())->all());

        Message::matchParticipants($messages, $members);
        $messages->loadMissing('participant');
        $members->concat($messages->pluck('participant')->filter())->loadMissing('participantable');
    }

    /**
     * @param  iterable<Conversation>  $conversations
     * @return EloquentCollection<array-key, Message>
     */
    private static function attachLastMessages(iterable $conversations): EloquentCollection
    {
        // Two parents of one eager load share the instance: it is set once.
        [$found, $others] = collect($conversations)
            ->unique(fn (self $conversation) => spl_object_id($conversation))
            ->partition(fn (self $conversation) => array_key_exists(self::LAST_MESSAGE_ID, $conversation->getAttributes()));

        (new EloquentCollection($others->values()->all()))->load('lastMessage.participant.participantable');

        $ids = $found->map(fn (self $conversation) => $conversation->getAttribute(self::LAST_MESSAGE_ID))->filter()->values()->all();

        $messages = Wirechat::messageModelClass()::query()
            ->findMany($ids)
            ->keyBy(fn (Message $message) => $message->getKey());

        foreach ($found as $conversation) {
            $id = $conversation->getAttribute(self::LAST_MESSAGE_ID);

            $conversation->setRelation('lastMessage', $id === null ? null : $messages->get($id));
            unset($conversation->{self::LAST_MESSAGE_ID});
        }

        return $messages;
    }

    private function overridesLastMessage(): bool
    {
        return (new \ReflectionMethod($this, 'lastMessage'))->getDeclaringClass()->getName() !== self::class;
    }

    /**
     * Pending and historical message requests attached to this conversation.
     *
     * @return HasMany<MessageRequest, $this>
     */
    public function messageRequests(): HasMany
    {
        return $this->hasMany(Wirechat::messageRequestModelClass(), 'conversation_id');
    }

    /**
     * @return HasMany<MessageRequest, $this>
     */
    public function pendingMessageRequests(): HasMany
    {
        return $this->messageRequests()->pending();
    }

    public function pendingMessageRequestFor(Model|Authenticatable $recipient): ?MessageRequest
    {
        if ($this->relationLoaded('messageRequests')) {
            /** @var ?MessageRequest $request */
            $request = collect($this->messageRequests)
                ->filter(fn (MessageRequest $request): bool => $request->status === MessageRequestStatus::PENDING
                    && (string) $request->recipient_id === (string) $recipient->getKey()
                    && $request->recipient_type === $recipient->getMorphClass())
                ->sortByDesc('id')
                ->first();

            return $request;
        }

        /** @var ?MessageRequest $request */
        $request = $this->pendingMessageRequests()
            ->whereRecipient($recipient)
            ->latest('id')
            ->first();

        return $request;
    }

    public function pendingMessageRequestFrom(Model|Authenticatable $sender): ?MessageRequest
    {
        if ($this->relationLoaded('messageRequests')) {
            /** @var ?MessageRequest $request */
            $request = collect($this->messageRequests)
                ->filter(fn (MessageRequest $request): bool => $request->status === MessageRequestStatus::PENDING
                    && (string) $request->sender_id === (string) $sender->getKey()
                    && $request->sender_type === $sender->getMorphClass())
                ->sortByDesc('id')
                ->first();

            return $request;
        }

        /** @var ?MessageRequest $request */
        $request = $this->pendingMessageRequests()
            ->whereSender($sender)
            ->latest('id')
            ->first();

        return $request;
    }

    public function latestPendingMessageRequest(): ?MessageRequest
    {
        if ($this->relationLoaded('messageRequests')) {
            /** @var ?MessageRequest $request */
            $request = collect($this->messageRequests)
                ->filter(fn (MessageRequest $request): bool => $request->status === MessageRequestStatus::PENDING)
                ->sortByDesc('id')
                ->first();

            return $request;
        }

        /** @var ?MessageRequest $request */
        $request = $this->pendingMessageRequests()
            ->latest('id')
            ->first();

        return $request;
    }

    public function hasPendingMessageRequestFor(Model|Authenticatable $recipient): bool
    {
        if (static::class === self::class && ! $this->relationLoaded('messageRequests')) {
            return $this->pendingMessageRequests()->whereRecipient($recipient)->exists();
        }

        return $this->pendingMessageRequestFor($recipient) !== null;
    }

    public function hasPendingMessageRequestFrom(Model|Authenticatable $sender): bool
    {
        if (static::class === self::class && ! $this->relationLoaded('messageRequests')) {
            return $this->pendingMessageRequests()->whereSender($sender)->exists();
        }

        return $this->pendingMessageRequestFrom($sender) !== null;
    }

    public function hasActiveMessageRequest(): bool
    {
        if (static::class === self::class && ! $this->relationLoaded('messageRequests')) {
            return $this->pendingMessageRequests()->exists();
        }

        return $this->latestPendingMessageRequest() !== null;
    }

    public function createMessageRequestFor(Model|Authenticatable $recipient, Model|Authenticatable|null $sender = null): MessageRequest
    {
        abort_if(! $this->isPrivate(), 403, __('wirechat::errors.request_private_only'));

        $sender ??= auth()->user();

        abort_if(! $sender, 403, __('wirechat::errors.request_needs_sender'));
        abort_if($recipient->belongsToConversation($this), 422, __('wirechat::errors.already_participant'));

        $existingRequest = $this->pendingMessageRequestFor($recipient);

        if ($existingRequest) {
            return $existingRequest;
        }

        abort_if($this->hasActiveMessageRequest(), 409, __('wirechat::errors.request_pending'));

        /** @var MessageRequest $created */
        $created = $this->messageRequests()->create([
            'sender_id' => $sender->getKey(),
            'sender_type' => $sender->getMorphClass(),
            'recipient_id' => $recipient->getKey(),
            'recipient_type' => $recipient->getMorphClass(),
        ]);

        $this->forgetLoadedMessageRequests();

        return $created;
    }

    public function acceptMessageRequestFor(Model|Authenticatable $recipient, Model|Authenticatable|null $reviewedBy = null): Participant
    {
        abort_if(! $this->isPrivate(), 403, __('wirechat::errors.request_private_only'));

        // Accepting and dismissing take turns; whoever comes second finds no pending request.
        return WriteTransaction::run($this, function () use ($recipient, $reviewedBy): Participant {
            $request = $this->freshPendingMessageRequestFor($recipient);

            abort_if(! $request, 404, __('wirechat::errors.request_not_found'));

            /** @var Participant|null $participant */
            $participant = $this->participants()
                ->withoutGlobalScopes()
                ->whereParticipantable($recipient)
                ->first();

            if (! $participant) {
                $participant = $this->addParticipant($recipient, ParticipantRole::OWNER);
            }

            $participant->forceFill([
                'conversation_read_at' => now(),
                'marked_unread_at' => null,
                'last_active_at' => now(),
            ])->save();

            $request->approve($reviewedBy);
            $request->delete();
            $this->forgetLoadedMessageRequests();
            rescue(fn () => app(MessageReceipts::class)->record($participant, null));

            return $participant->refresh();
        });
    }

    public function dismissMessageRequestFor(Model|Authenticatable $recipient, Model|Authenticatable|null $reviewedBy = null): ?MessageRequest
    {
        abort_if(! $this->isPrivate(), 403, __('wirechat::errors.request_private_only'));

        return WriteTransaction::run($this, function () use ($recipient, $reviewedBy): ?MessageRequest {
            $request = $this->freshPendingMessageRequestFor($recipient);

            if (! $request) {
                return null;
            }

            $request->dismiss($reviewedBy);
            $request->forceFill([
                'conversation_id' => null,
            ])->save();

            $this->forgetLoadedMessageRequests();
            $this->unsetRelation('participants');

            if (! $recipient->belongsToConversation($this)) {
                $this->delete();
            }

            return $request->refresh();
        });
    }

    /** The stored pending request, not one loaded before the lock was held. */
    private function freshPendingMessageRequestFor(Model|Authenticatable $recipient): ?MessageRequest
    {
        /** @var ?MessageRequest $request */
        $request = $this->pendingMessageRequests()
            ->whereRecipient($recipient)
            ->latest('id')
            ->first();

        return $request;
    }

    public function canBeAccessedBy(Model|Authenticatable $user): bool
    {
        if ($user->belongsToConversation($this)) {
            return true;
        }

        return $this->isPrivate() && $this->hasPendingMessageRequestFor($user);
    }

    public function displayPeer(Model|Authenticatable $reference): ?Model
    {
        if ($this->isGroup()) {
            return null;
        }

        if ($this->isSelf()) {
            return $reference instanceof Model ? $reference : null;
        }

        if ($reference->belongsToConversation($this)) {
            $peerParticipant = $this->peerParticipant($reference);

            if ($peerParticipant?->participantable instanceof Model) {
                return $peerParticipant->participantable;
            }

            return $this->latestPendingMessageRequest()?->recipient;
        }

        return $this->pendingMessageRequestFor($reference)?->sender;
    }

    /**
     * The panel whose message-request rules bind a stored pending request. The
     * client chooses the panel, so it cannot lift or loosen them: the strictest
     * panel with requests applies. Null when no panel has them.
     */
    private function messageRequestRulesPanel(?Panel $panel): ?Panel
    {
        $panels = array_filter(
            [...array_values(app(PanelRegistry::class)->all()), $panel],
            fn (?Panel $other): bool => (bool) $other?->hasMessageRequests(),
        );

        usort($panels, fn (Panel $a, Panel $b): int => $a->getMaxPendingRequestMessages() <=> $b->getMaxPendingRequestMessages());

        return array_first($panels);
    }

    /**
     * How many messages a sender may have in this thread while its request is
     * pending, seen from the given panel. Only meaningful together with
     * pendingRequestLimiting().
     */
    public function pendingMessageLimit(?Panel $panel): int
    {
        return (int) $this->messageRequestRulesPanel($panel)?->getMaxPendingRequestMessages();
    }

    /**
     * The pending request that limits what this sender may still send here, or
     * null when no panel uses requests or nothing is pending.
     */
    public function pendingRequestLimiting(Model|Authenticatable $sender, ?Panel $panel): ?MessageRequest
    {
        if (! $this->isPrivate() || $this->messageRequestRulesPanel($panel) === null) {
            return null;
        }

        /** @var ?MessageRequest $request */
        $request = $this->pendingMessageRequests()->whereSender($sender)->latest('id')->first();

        return $request;
    }

    /** Whether the rules of a group let this member write. Other chats are not limited here. */
    public function acceptsPostsFrom(Participant $participant): bool
    {
        return ! $this->isGroup() || (bool) $this->group?->allowsMembersToSendMessages() || $participant->isAdmin();
    }

    /**
     * Whether files in this thread must stay hidden from the viewer because
     * they have not accepted its message request yet.
     */
    public function hidesAttachmentsFrom(Model|Authenticatable|null $viewer, ?Panel $panel): bool
    {
        return $viewer !== null
            && $this->isPrivate()
            && $this->messageRequestRulesPanel($panel) !== null
            && $this->pendingMessageRequests()->whereRecipient($viewer)->exists();
    }

    /**
     * The same check as hidesAttachmentsFrom for a page of recording labels.
     * Keep an application's custom relationship or visibility rule authoritative.
     *
     * @internal
     *
     * @param  EloquentCollection<int, Conversation>  $conversations
     * @return list<int|string>
     */
    public static function hiddenAttachmentPreviewIds(EloquentCollection $conversations, Model|Authenticatable $viewer, Panel $panel): array
    {
        $connection = $conversations->first()?->getConnectionName();
        if ($conversations->contains(fn (self $chat) => $chat::class !== self::class || $chat->getConnectionName() !== $connection)
            || Wirechat::messageRequestModelClass() !== MessageRequest::class) {
            return $conversations->filter(fn (self $chat) => $chat->hidesAttachmentsFrom($viewer, $panel))->modelKeys();
        }

        $private = $conversations->filter(fn (self $chat) => $chat->isPrivate());
        if ($private->first()?->messageRequestRulesPanel($panel) === null) {
            return [];
        }

        return MessageRequest::on($connection)->pending()->whereRecipient($viewer)
            ->whereIn('conversation_id', $private->modelKeys())
            ->pluck('conversation_id')->all();
    }

    public function forgetLoadedMessageRequests(): void
    {
        unset($this->relations['messageRequests']);
    }

    /**
     * ------------------------
     * SCOPES
     */
    public function scopePrivateChats(Builder $query): void
    {
        $query->where($this->qualifyColumn('type'), ConversationType::PRIVATE);
    }

    public function scopeGroupChats(Builder $query): void
    {
        $query->where($this->qualifyColumn('type'), ConversationType::GROUP);
    }

    public function scopeSelfChats(Builder $query): void
    {
        $query->where($this->qualifyColumn('type'), ConversationType::SELF);
    }

    public function scopeDisappearing(Builder $query): void
    {
        $query->whereNotNull('disappearing_duration')->whereNotNull('disappearing_started_at');
    }

    /** What a chat list can show. A private chat shows once both are members. */
    public function scopeListable(Builder $query): void
    {
        $type = $this->qualifyColumn('type');

        $query->whereIn($type, [ConversationType::GROUP, ConversationType::SELF, ConversationType::PRIVATE])
            ->where(fn (Builder $query) => $query->where($type, '<>', ConversationType::PRIVATE)
                ->orHas('participants', '=', 2));
    }

    public function scopeWithoutClosedSelfChats(Builder $query): void
    {
        if (! Access::selfMessaging()) {
            $query->where($this->qualifyColumn('type'), '<>', ConversationType::SELF);
        }
    }

    public function scopeWhereHasParticipant(Builder $query, $userId, $userType): void
    {
        // Start an unrestricted list with the viewer's scoped memberships.
        // When rechecking a page of known IDs, probe only those conversations.
        if ($query->getQuery()->wheres === [] && static::class === self::class
            && Wirechat::participantModelClass() === Participant::class) {
            $memberships = $this->participants()->getRelated()->newQuery()
                ->select('conversation_id')
                ->where('participantable_id', $userId)
                ->where('participantable_type', $userType);
            $query->whereIn($this->getQualifiedKeyName(), $memberships);

            return;
        }

        $query->whereHas('participants', function ($query) use ($userId, $userType) {
            $query->where('participantable_id', $userId)
                ->where('participantable_type', $userType);
        });
    }

    /**
     * What the viewer's chat list keeps: chats with a message, and groups nobody has
     * written in yet. One the viewer cleared or deleted stays away until something new.
     */
    public function scopeWithoutBlanksExceptNewGroups(Builder $query): void
    {
        $viewer = auth()->user();

        // As withoutBlanks(), which the or-branch would otherwise be left alone without.
        if (! $viewer) {
            return;
        }

        $query->where(fn (Builder $either) => $either->scopes(['withoutBlanks'])
            ->orWhere(fn (Builder $empty) => $empty->scopes(['groupChats'])
                ->whereDoesntHave('messages', fn (Builder $messages) => $messages->withoutGlobalScope(WithoutRemovedMessages::class))
                ->whereHas('participants', fn (Builder $participants) => $participants->whereParticipantable($viewer)->scopes(['notClearedOrDeleted']))));
    }

    /**
     * Exclude blank conversations that have no messages at all,
     * including those that where deleted by the user-meaning .
     */
    public function scopeWithoutBlanks(Builder $builder): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $messagesTable = Wirechat::messageModelTable();
        $participantsTable = Wirechat::participantModelTable();

        $builder->whereHas('messages', function (Builder $q) use ($user, $messagesTable, $participantsTable) {
            // Remove the global scope that hides removed messages so we can apply our own logic here
            $q->withoutGlobalScope(WithoutRemovedMessages::class)

                // We only want messages that are NOT deleted by the current user's participant in this conversation
                ->whereDoesntHave('actions', function ($aq) use ($user, $messagesTable, $participantsTable) {
                    $aq->scopes(['deletions', 'byParticipants'])

                        // actor_id (actions) must reference a participant row that belongs to the same conversation
                        // AND that participant row must belong to the current authenticated user.
                        ->whereExists(function ($ex) use ($user, $participantsTable, $messagesTable) {
                            $ex->select(DB::raw(1))
                                ->from($participantsTable)
                                // actions.actor_id = participants.id
                                ->whereColumn("$participantsTable.id", 'actor_id')
                                // participants.conversation_id = messages.conversation_id
                                ->whereColumn("$participantsTable.conversation_id", "$messagesTable.conversation_id")
                                // participant belongs to current auth user
                                ->where("$participantsTable.participantable_id", $user->getKey())
                                ->where("$participantsTable.participantable_type", $user->getMorphClass());
                        });
                });
        });
    }

    /**
     * Scope a query to only include conversation where user cleared all messages users.
     */
    public function scopeWithoutCleared(Builder $builder): void
    {
        $this->withoutMarkedConversations($builder, 'conversation_cleared_at');
    }

    /** @param Builder<static> $builder */
    public function scopeWithoutDeleted(Builder $builder)
    {
        $this->withoutMarkedConversations($builder, 'conversation_deleted_at');
    }

    /** @param Builder<static> $builder */
    private function withoutMarkedConversations(Builder $builder, string $marker): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $updated = $builder->qualifyColumn('updated_at');
        $builder->whereHas('participants', function ($participants) use ($user, $marker, $updated) {
            $participants->whereParticipantable($user)->unmarkedSince($marker, $updated);
        });
    }

    /**
     * Include conversations that were marked as deleted by the auth participant.
     */
    public function scopeWithDeleted(Builder $builder)
    {
        $user = auth()->user();

        if ($user) {
            $builder->whereHas('participants', fn ($query) => $query->whereParticipantable($user));
        }
    }

    /**
     * Get the peer participant in a private or self conversation.
     *
     * This method retrieves the other participant in a private conversation
     * or returns the given reference user for self conversations.
     *
     * @param  Model|Authenticatable  $reference  The reference user/model to exclude.
     * @return Participant|null The other participant or null if not applicable.
     */
    public function peerParticipant(Model|Authenticatable $reference): ?Participant
    {
        // Return null if user does not belong to conversation
        if (! $reference->belongsToConversation($this)) {
            return null;
        }

        if (! in_array($this->type, [ConversationType::PRIVATE, ConversationType::SELF])) {
            return null;
        }

        if ($this->isSelf()) {
            return $this->participant($reference);
        }

        $participants = $this->relationLoaded('participants') ? $this->participants : $this->participants()->get();

        return $participants->first(fn (Participant $member) => ! $member->isParticipantable($reference));
    }

    /**
     * Get all peer participants in a conversation, excluding the reference user.
     *
     * This method retrieves all other participants in a conversation
     * except for the given reference user.
     *
     * @param  Model  $reference  The reference user/model to exclude.
     * @return Collection<int, Participant> A collection of peer participants.
     */
    public function peerParticipants(Model $reference): Collection
    {
        // Return an empty collection if the user does not belong to the conversation
        if (! $reference->belongsToConversation($this)) {
            return collect();
        }

        // Check if 'participants' relationship is already loaded
        if ($this->relationLoaded('participants')) {
            return collect($this->participants)->reject(fn (Participant $member) => $member->isParticipantable($reference));
        }

        // If not loaded, use the query scope

        return $this->participants()->withoutParticipantable($reference)->get();
    }

    /**
     * Get receiver Participant for Private Conversation
     * will return null for Self Conversation
     *
     * @deprecated
     *
     * @return HasOne<Participant, $this>
     */
    public function receiverParticipant(): HasOne
    {
        $user = auth()->user();

        return $this->hasOne(Wirechat::participantModelClass(), 'conversation_id')
            ->withoutParticipantable($user)
            ->owners()
            ->withWhereHas('conversation', function ($query) {
                $query->whereIn('type', [ConversationType::PRIVATE]);
            });
    }

    /**
     * Get Auth Participant all types Private Conversation
     * will return Auth for Self Conversation
     *
     * @deprecated
     *
     * @return HasOne<Participant, $this>
     */
    public function authParticipant(): HasOne
    {
        $user = auth()->user();

        return $this->hasOne(Wirechat::participantModelClass(), 'conversation_id')
            ->whereParticipantable($user)
            ->owners();
    }

    /**
     * Get the receiver of the private conversation
     * */
    public function getReceiver()
    {
        // Check if the conversation is private or self
        if (! in_array($this->type, [ConversationType::PRIVATE, ConversationType::SELF])) {
            return null;
        }

        // If it's a self conversation, return the authenticated user
        if ($this->isSelf()) {
            return auth()->user();
        }

        // Get participants for the current conversation
        $participants = $this->participants()->where('conversation_id', $this->id);

        // Try to find the receiver excluding the authenticated user
        $receiverParticipant = $participants->withoutParticipantable(auth()->user())->first();
        if ($receiverParticipant) {
            return $receiverParticipant->participantable;
        }

        // If no other participant is found, return the authenticated user as the receiver
        return auth()->user();
    }

    /**
     * Mark the conversation as read for the current authenticated user.
     *
     * @param  Model  $user||null
     *                             If not user is passed ,it will attempt to user auth(),if not available then will return null
     */
    public function markAsRead(?Model $user = null)
    {

        $user ??= auth()->user();
        if ($user == null) {

            return null;
            // code...
        }

        $participant = $this->participant($user);
        $before = $participant?->conversation_read_at;

        // Nothing new since the last read: no writer is waiting for a tick.
        if ($participant?->forceFill(['conversation_read_at' => now(), 'marked_unread_at' => null])->save()
            && ($before === null || $this->updated_at === null || $this->updated_at->gte($before))) {
            // An install without the table must still mark as read.
            rescue(fn () => app(MessageReceipts::class)->record($participant, $before));
            MessageDelivery::afterCommit($participant, fn () => app(MessageReceipts::class)->nudgeSenders($user, $before, $this->getKey()));
        }
    }

    /**
     * Show the chat as unread to this member again, until it is opened or marked
     * as read. The read marker stays, so nobody else sees a difference.
     */
    public function markAsUnread(Model|Authenticatable|null $user = null): void
    {
        $user ??= auth()->user();

        if ($user !== null) {
            $this->participant($user)?->forceFill(['marked_unread_at' => now()])->save();
        }
    }

    /**
     * Determine if the conversation has been fully read by a specific user.
     *
     * This method checks if the last read timestamp of the participant is later
     * than the last update timestamp of the conversation. If a `Participant`
     * instance is provided, it is used directly; otherwise, the participant
     * is retrieved from the conversation.
     *
     * @param  Model|Participant  $user  The user model or Participant instance.
     * @return bool True if the conversation has been fully read, false otherwise.
     */
    public function readBy(Model|Participant $user): bool
    {
        $participant = $user instanceof Participant ? $user : $this->participant($user);

        return $participant?->conversation_read_at > $this->updated_at;
    }

    /**
     * Retrieve unread messages in this conversation for a specific user.
     *
     * @param  Model  $user
     * @return EloquentCollection<int,Message>
     */
    public function unreadMessages(Model|Authenticatable $user): EloquentCollection
    {
        return (new UnreadMessages($user))->inConversation($this)?->get() ?? new EloquentCollection;
    }

    /**
     * Build a correlated subquery for unread messages for a specific user.
     *
     * @return Builder<Message>
     */
    protected static function unreadSubqueryFor(Model|Authenticatable $user): Builder
    {
        return (new UnreadMessages($user))->forAggregate()
            ->whereColumn(Wirechat::messageModelTable().'.conversation_id', Wirechat::conversationModelTable().'.id');
    }

    /**
     * Build a correlated subquery for unread message counts for a specific user.
     *
     * This is useful for preloading unread counts on conversation lists without
     * triggering one unread query per conversation row during rendering.
     *
     * @return Builder<Message>
     */
    public static function unreadCountSubqueryFor(Model|Authenticatable $user): Builder
    {
        return static::unreadSubqueryFor($user)
            ->selectRaw('COUNT(*)');
    }

    /**
     * Build a correlated subquery that reports whether unread messages exist.
     *
     * @return Builder<Message>
     */
    public static function unreadExistsSubqueryFor(Model|Authenticatable $user): Builder
    {
        return static::unreadSubqueryFor($user)
            ->selectRaw('1')
            ->orderByDesc(Wirechat::messageModelTable().'.created_at')
            ->limit(1);
    }

    /** A host may override the subqueries or use different membership rules. */
    private static function usesStandardUnreadQueries(): bool
    {
        return static::class === self::class
            && Wirechat::participantModelClass() === Participant::class
            && Wirechat::messageModelClass() === Message::class
            // A host join can multiply the marker or shadow a correlated column.
            && (new Participant)->usesStandardMembershipScopes()
            && array_map(get_class(...), (new Message)->getGlobalScopes()) === [
                SoftDeletingScope::class => SoftDeletingScope::class,
                WithoutRemovedMessages::class => WithoutRemovedMessages::class,
            ];
    }

    /**
     * Add a preloaded unread-count subquery to the conversation query.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithUnreadCountFor(
        Builder $query,
        Model|Authenticatable $user,
        string $column = 'unread_messages_count'
    ): Builder {
        $count = self::usesStandardUnreadQueries()
            ? (new UnreadMessages($user))->forList(indicator: false)
            : static::unreadCountSubqueryFor($user);

        return $query->addSelect([$column => $count]);
    }

    /**
     * Add a preloaded unread-exists subquery to the conversation query.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithUnreadExistsFor(
        Builder $query,
        Model|Authenticatable $user,
        string $column = 'has_unread_messages'
    ): Builder {
        $indicator = self::usesStandardUnreadQueries()
            ? (new UnreadMessages($user))->forList(indicator: true)
            : static::unreadExistsSubqueryFor($user);

        return $query->addSelect([$column => $indicator]);
    }

    /**
     * Get the total unread message count across all conversations for the specified user.
     * A chat marked as unread that has no unread message counts as one.
     */
    public static function getTotalUnreadCountFor(Model|Authenticatable $user): int
    {
        $messages = new UnreadMessages($user);

        return self::usesStandardUnreadQueries()
            ? (int) $messages->forTotalCount()->value('aggregate')
            : (int) $messages->forTotal()->count() + $messages->markedWithoutMessages()->count();
    }

    /**
     * Get unread messages count for the specified user.
     */
    public function getUnreadCountFor(Model $model): int
    {
        return (int) (new UnreadMessages($model))->inConversation($this)?->count();
    }

    /**
     * ----------------------------------------
     * ----------------------------------------
     * Disappearing
     * --------------------------------------------
     */

    /**
     * Check if conversation allows disappearing messages.
     */
    public function hasDisappearingTurnedOn(): bool
    {
        return $this->disappearing_duration > 0 && $this->disappearing_started_at !== null;
    }

    /**
     * Turn on disappearing messages for the conversation.
     *
     * @param  int  $durationInSeconds  The duration for disappearing messages in seconds.
     *
     * @throws \InvalidArgumentException
     */
    public function turnOnDisappearing(int $durationInSeconds): void
    {
        // Validate that the duration is not negative and is at least 1 hour
        if ($durationInSeconds < 3600) {
            throw new \InvalidArgumentException('Disappearing messages duration must be at least 1 hour (3600 seconds).');
        }

        $this->update([
            'disappearing_duration' => $durationInSeconds,
            'disappearing_started_at' => Carbon::now(),
        ]);
    }

    /**
     * Turn off disappearing messages for the conversation.
     */
    public function turnOffDisappearing(): void
    {
        $this->update([
            'disappearing_duration' => null,
            'disappearing_started_at' => null,
        ]);
    }

    /**
     * Delete all messages for the given participant and check if the conversation can be deleted.
     *
     * @param  Model|Authenticatable  $user  The participant whose messages are to be deleted.
     */
    public function deleteFor(Model|Authenticatable $user): ?bool
    {
        // Ensure the participant belongs to the conversation
        abort_unless($user->belongsToConversation($this), 403, __('wirechat::errors.user_not_in_conversation'));

        // Clear conversation history for this user
        $this->clearFor($user);

        // Mark this participant's conversation_deleted_at
        $participant = $this->participant($user);
        $participant->conversation_deleted_at = Carbon::now();
        $participant->save();

        // Then force delete it
        if ($this->isSelfConversation()) {
            return $this->forceDelete();
        }

        // Check if the conversation is private or self
        if ($this->isPrivate()) {

            // Get Participants
            // !use make sure to get new query() otherwise participants won't be retrieved correctly
            $participants = $this->participants()->get();

            // Check if all participants have deleted the conversation
            $deletedByBothParticipants = $participants->every(function ($participant) {
                return $participant->hasDeletedConversation(true) == true;
            });

            // If all participants have deleted the conversation, force delete it
            // A pending thread only has its sender as participant. Removing it would
            // orphan the request and let the sender start over with a fresh limit.
            $keepsPendingRequest = $this->messageRequestRulesPanel(Wirechat::currentPanel() ?? rescue(fn () => Wirechat::getDefaultPanel(), report: false)) !== null
                && $this->pendingMessageRequests()->exists();

            if ($deletedByBothParticipants && ! $keepsPendingRequest) {
                return $this->forceDelete();
            }
        }

        return null;
    }

    /**
     * Check if a given user has deleted all messages in the conversation using the deleteForMe
     */
    public function hasBeenDeletedBy(Model|Authenticatable $user): bool
    {
        $participant = $this->participant($user);

        return $participant->hasDeletedConversation(checkDeletionExpired: true);
    }

    public function clearFor(Model|Authenticatable $user)
    {
        // Ensure the participant belongs to the conversation
        abort_unless($user->belongsToConversation($this), 403, __('wirechat::errors.user_not_in_conversation'));

        // Update the participant's `conversation_cleared_at` to the current timestamp
        $this->participant($user)->forceFill(['conversation_cleared_at' => now(), 'marked_unread_at' => null])->save();
    }

    /**
     * Check if the conversation is a self conversations
     */
    public function isSelfConversation(): bool
    {

        return $this->isSelf();
    }

    /**
     * @return HasOne<Group, $this>
     */
    public function group()
    {
        return $this->hasOne(Wirechat::groupModelClass(), 'conversation_id');
    }

    /**
     * Whether the panel lets this user delete the other person's messages here
     * for both of them. Never while a message request is pending, nor when one
     * of the two may not write to the other.
     */
    public function allowsDeletingPeerMessages(Model|Authenticatable $user): bool
    {
        if (! $this->isPrivate() || ! Wirechat::currentPanel()?->hasDeleteAnyMessageInPrivateChats()) {
            return false;
        }

        // Null unless the user is in the chat.
        $peer = $this->peerParticipant($user)?->participantable;

        return $peer instanceof Model && $user instanceof Model
            && ! $this->pendingMessageRequests()->exists()
            && (! method_exists($user, 'canSendMessageTo') || $user->canSendMessageTo($peer))
            && (! method_exists($peer, 'canSendMessageTo') || $peer->canSendMessageTo($user));
    }

    public function isPrivate(): bool
    {
        return $this->type == ConversationType::PRIVATE;
    }

    /**
     * Check if conversation type is SELF
     */
    public function isSelf(): bool
    {
        return $this->type == ConversationType::SELF;
    }

    /**
     * Check if conversation type is GROUP
     */
    public function isGroup(): bool
    {
        return $this->type == ConversationType::GROUP;
    }

    /**
     * ------------------------------------------
     *  Role Checks
     * -------------------------------------------
     */
    public function isOwner(Model|Authenticatable $model): bool
    {

        $participant = $this->participant($model);

        return $participant->isOwner();
    }

    /**
     * ------------------------------------------
     *  Role Checks
     * -------------------------------------------
     */
    public function isAdmin(Model|Authenticatable $model): bool
    {

        $participant = $this->participant($model);

        return $participant->isAdmin();
    }

    /** @param Builder<Conversation> $query */
    public function scopeOfType(Builder $query, ConversationType $type): void
    {
        $query->where('type', $type->value);
    }

    /** @param Builder<Conversation> $query */
    public function scopeWithoutGroups(Builder $query): void
    {
        $query->where('type', '!=', ConversationType::GROUP->value);
    }
}
