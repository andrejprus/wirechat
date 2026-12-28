<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;
use Wirechat\Wirechat\Database\Factories\GroupFactory;
use Wirechat\Wirechat\Enums\GroupType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Services\CountryRestrictions;
use Wirechat\Wirechat\Services\GroupRules;
use Wirechat\Wirechat\Support\Countries;
use Wirechat\Wirechat\Support\JoinRequestData;
use Wirechat\Wirechat\Support\Like;
use Wirechat\Wirechat\Support\LiveUpdates;
use Wirechat\Wirechat\Support\MediaOptimizer;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * @property int $id
 * @property int $conversation_id
 * @property string|null $name
 * @property string|null $description
 * @property string|null $avatar_url
 * @property GroupType $type
 * @property bool $allow_members_to_send_messages
 * @property bool $allow_members_to_add_others
 * @property bool $allow_members_to_edit_group_info
 * @property bool $allow_members_to_invite_others_via_link
 * @property int $admins_must_approve_new_members when turned on, admins must approve anyone who wants to join group
 * @property array<string, mixed>|null $meta
 * @property list<string>|null $allowed_countries
 * @property string|null $rules
 * @property int|null $minimum_age
 * @property string|null $password a hash; not mass assignable
 * @property string|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Conversation|null $conversation
 * @property-read Attachment|null $cover
 * @property-read string|null $cover_url
 * @property-read Collection<int, Invite> $inviteLinks
 * @property-read Collection<int, JoinRequest> $joinRequests
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Group newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Group newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Group query()
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereAdminsMustApproveNewMembers($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereAllowMembersToAddOthers($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereAllowMembersToEditGroupInfo($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereAllowMembersToSendMessages($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereAvatarUrl($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereConversationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Group whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class Group extends Model
{
    use HasFactory;

    #[\Override]
    protected $fillable = [
        'conversation_id',
        'name',
        'description',
        'allow_members_to_invite_others_via_link',
        'meta',
    ];

    #[\Override]
    protected $casts = [
        'type' => GroupType::class,
        'allow_members_to_send_messages' => 'boolean',
        'allow_members_to_add_others' => 'boolean',
        'allow_members_to_edit_group_info' => 'boolean',
        'allow_members_to_invite_others_via_link' => 'boolean',
        'admins_must_approve_new_members' => 'boolean',
        'meta' => 'array',
        'allowed_countries' => 'array',
        'minimum_age' => 'integer',
        'password' => 'hashed',
    ];

    #[\Override]
    protected $hidden = ['password'];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('groups');
        parent::__construct($attributes);
    }

    #[\Override]
    protected static function booted(): void
    {
        static::updated(function (self $group): void {
            if ($group->wasChanged(['name', 'description', 'avatar_url', 'rules'])) {
                app(LiveUpdates::class)->conversation($group, $group->conversation_id, 'info');
            }

            // The chat list shows these two.
            if ($group->wasChanged(['name', 'avatar_url'])) {
                app(LiveUpdates::class)->nameOrPhoto($group, $group->conversation_id);
            }

            if ($group->wasChanged([
                'type',
                'password',
                'allow_members_to_send_messages',
                'allow_members_to_add_others',
                'allow_members_to_edit_group_info',
                'allow_members_to_invite_others_via_link',
                'admins_must_approve_new_members',
                'allowed_countries',
                'minimum_age',
            ])) {
                app(LiveUpdates::class)->conversation($group, $group->conversation_id, 'permissions');
            }
        });

        static::deleted(function ($group) {
            $group->cover?->delete();

            $group->joinRequests()->delete();
            $group->inviteLinks()->delete();
        });
    }

    /**
     * since you have a non-standard namespace;
     * the resolver cannot guess the correct namespace for your Factory class.
     * so we exlicilty tell it the correct namespace
     */
    protected static function newFactory()
    {
        return GroupFactory::new();
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Wirechat::conversationModelClass());
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->cover?->url;
    }

    /**
     * The photo for those in the group: resized on a panel with imageThumbnails(),
     * else cover_url. Pages for people outside the group use cover_url.
     */
    public function coverImageUrl(string $size = 'small', ?Panel $panel = null): ?string
    {
        return $this->cover?->thumbnailUrl($size, $panel) ?? $this->cover_url;
    }

    /**
     * Check if group is owned by
     */
    public function isOwnedBy(Model|Authenticatable $user): bool
    {
        $conversation = $this->conversation;

        if ($conversation->relationLoaded('participants')) {
            return $conversation->participants->contains(
                fn (Participant $participant) => $participant->isParticipantable($user) && $participant->isOwner()
            );
        }

        return $conversation->participants()
            ->whereParticipantable($user)
            ->owners()
            ->exists();
    }

    /** Name or description contains the text. */
    public function scopeMatchingText(Builder $query, string $needle): void
    {
        $query->where(function (Builder $fields) use ($needle): void {
            foreach (['name', 'description'] as $field) {
                Like::orWhereContains($fields, $field, $needle);
            }
        });
    }

    /**
     * @return MorphOne<Attachment, $this>
     */
    public function cover(): MorphOne
    {
        return $this->morphOne(Wirechat::attachmentModelClass(), 'attachable');
    }

    /** Store a new cover before the caller removes any previous one. */
    public function storeCoverPhoto(UploadedFile $photo): Attachment
    {
        $diskName = Wirechat::storage()->groupPhotoDisk();
        $disk = Storage::disk($diskName);
        $directory = Wirechat::storage()->attachmentsDirectory();
        $quality = MediaOptimizer::cleaningQuality();
        $image = $quality === null
            ? MediaOptimizer::image((string) $photo->get(), MediaOptimizer::AVATAR_SIDE)
            : MediaOptimizer::clean((string) $photo->get(), MediaOptimizer::AVATAR_SIDE, $quality)
                ?? throw ValidationException::withMessages(['photo' => __('wirechat::chat.labels.upload_failed')]);
        $original = $quality === null ? $photo->getClientOriginalName()
            : pathinfo($photo->getClientOriginalName(), PATHINFO_FILENAME).'.'.$image['extension'];
        $name = Str::random(40).'.'.($image['extension'] ?? ($photo->guessExtension() ?: 'bin'));
        $path = trim($directory.'/'.$name, '/');
        $connection = $this->getConnection();

        return $connection->transaction(function () use ($photo, $image, $quality, $original, $connection, $disk, $diskName, $directory, $name, $path) {
            $connection->afterRollBack(static fn () => $disk->delete($path));
            try {
                // Livewire can return a path even when a non-throwing disk rejected the write.
                $stored = ($image === null ? $photo->storeAs($directory, $name, $diskName) : $disk->put($path, $image['bytes']))
                    && $disk->exists($path);
            } catch (FilesystemException $e) {
                report($e);
                $stored = false;
            }

            if (! $stored) {
                throw ValidationException::withMessages(['photo' => __('wirechat::chat.labels.upload_failed')]);
            }

            $cover = $this->cover()->create([
                'file_path' => $path,
                'file_name' => $name,
                'original_name' => $original,
                'mime_type' => $image['mime'] ?? Wirechat::attachmentModelClass()::resolveMimeType($photo, $path, $diskName),
                'url' => $disk->url($path),
            ]);

            if (! $cover->exists) {
                throw new RuntimeException('Unable to persist the group cover.');
            }

            // The upload as it arrived is not kept.
            if ($quality !== null && $photo instanceof TemporaryUploadedFile) {
                $connection->afterCommit(static fn () => rescue(static fn () => $photo->delete(), report: false));
            }

            return $cover;
        });
    }

    /**
     * @return MorphMany<Invite, $this>
     */
    public function inviteLinks(): MorphMany
    {
        return $this->morphMany(Wirechat::inviteModelClass(), 'inviteable');
    }

    /**
     * @return MorphMany<JoinRequest, $this>
     */
    public function joinRequests(): MorphMany
    {
        return $this->morphMany(Wirechat::joinRequestModelClass(), 'joinable');
    }

    /**
     * @return MorphMany<JoinRequest, $this>
     */
    public function pendingJoinRequests(): MorphMany
    {
        return $this->joinRequests()->pending();
    }

    /** @return array{int, int|string} Number of pending requests and the newest id for the banner. */
    public function pendingJoinRequestSummary(): array
    {
        $requests = $this->pendingJoinRequests();
        $model = $requests->getRelated();
        if (static::class !== self::class || $model::class !== JoinRequest::class || $model->getKeyType() !== 'int') {
            // Keep host projections and casts. Not every engine can aggregate UUID keys.
            $count = $requests->count();

            return [$count, $count ? $requests->latest('id')->value('id') : 0];
        }

        $query = $requests->toBase()->reorder();
        $id = $query->getGrammar()->wrap($model->qualifyColumn('id'));
        $summary = $query->selectRaw("count(*) as pending_count, max({$id}) as latest_id")->first();

        return [(int) $summary->pending_count, (int) $summary->latest_id];
    }

    /**
     * Permissions
     */
    public function allowsMembersToSendMessages(): bool
    {
        return $this->allow_members_to_send_messages == true;
    }

    public function allowsMembersToAddOthers(): bool
    {
        return $this->allow_members_to_add_others == true;
    }

    public function allowsMembersToInviteOthersViaLink(): bool
    {
        return $this->allow_members_to_invite_others_via_link == true;
    }

    public function allowsMembersToEditGroupInfo(): bool
    {
        return $this->allow_members_to_edit_group_info == true;
    }

    /** Null or blank text removes the rules. */
    public function setRules(?string $rules): void
    {
        $this->forceFill(['rules' => app(GroupRules::class)->normalize($rules)])->save();
    }

    public function isPublic(): bool
    {
        return $this->type === GroupType::PUBLIC;
    }

    public function isPrivateAccess(): bool
    {
        return $this->type === GroupType::PRIVATE;
    }

    public function requiresInviteApproval(): bool
    {
        return (bool) $this->admins_must_approve_new_members;
    }

    public function inviteJoinBlockedFor(Model|Authenticatable $user): bool
    {
        /** @var Participant|null $participant */
        $participant = $this->conversation
            ->participants()
            ->withoutGlobalScopes()
            ->whereParticipantable($user)
            ->first();

        if (! $participant) {
            return false;
        }

        return $participant->isBannedByAdmin();
    }

    public function hasPendingJoinRequest(Model|Authenticatable $user): bool
    {
        return $this->pendingJoinRequests()
            ->whereRequester($user)
            ->exists();
    }

    /**
     * The countries an account must be from to enter; none means everyone.
     * Members already in the group stay when the list changes.
     *
     * @return list<string>
     */
    public function allowedCountries(): array
    {
        return array_values(array_filter((array) $this->allowed_countries, is_string(...)));
    }

    /** Unknown codes are left out. An empty list lifts the restriction. */
    public function restrictToCountries(array $countries): void
    {
        $countries = Countries::normalize($countries);
        $this->forceFill(['allowed_countries' => $countries === [] ? null : $countries])->save();
    }

    /** Joining through an invite link asks for it. Members already in the group stay. */
    public function hasPassword(): bool
    {
        return $this->passwordHash() !== null;
    }

    /** Null without a password, also before the column is migrated. */
    public function passwordHash(): ?string
    {
        $hash = $this->getAttributes()['password'] ?? null;

        return is_string($hash) && $hash !== '' ? $hash : null;
    }

    public function matchesPassword(#[\SensitiveParameter] string $password): bool
    {
        $hash = $this->passwordHash();

        return $hash !== null && Hash::check($password, $hash);
    }

    /** Null lifts the password. */
    public function setPassword(#[\SensitiveParameter] ?string $password): void
    {
        // Hashed here: the cast would store text that already looks like a hash as it is.
        $this->forceFill(['password' => $password === null ? null : Hash::make($password)])->save();
    }

    /** The age an account must have to take part; null means no limit. */
    public function minimumAge(): ?int
    {
        return $this->minimum_age;
    }

    /** One of AgeRestrictions::AGES, or null to lift the limit. Members below it lose access until they meet it. */
    public function restrictToAge(?int $age): void
    {
        abort_unless($age === null || in_array($age, AgeRestrictions::AGES, true), 422);

        WriteTransaction::run($this->conversation ?? $this, function () use ($age): void {
            $before = $this->minimumAge();
            $this->forceFill(['minimum_age' => $age])->save();
            $restrictions = app(AgeRestrictions::class);
            $restrictions->forget();

            if ($before === $age || ! $restrictions->enabled()) {
                return;
            }

            // Those whose access changes are told, so that open lists and chats follow.
            $members = $this->conversation->participants()->with('participantable')->get();
            $restrictions->preload($members->map->participantable->filter());

            foreach ($members as $member) {
                $account = $member->getRelationValue('participantable');

                if ($account instanceof Model && $restrictions->allows($before, $account) !== $restrictions->allows($age, $account)) {
                    app(LiveUpdates::class)->membership($member);
                }
            }
        });
    }

    public function requestToJoin(Model|Authenticatable $user, ?Invite $invite = null): JoinRequest
    {
        return WriteTransaction::run($this->conversation ?? $this, function () use ($user, $invite): JoinRequest {
            // Read again: the list may have changed since this model was loaded.
            if (app(CountryRestrictions::class)->enabled()) {
                app(CountryRestrictions::class)->ensureAdmits($this->newQuery()->useWritePdo()->find($this->getKey()), $user);
            }

            if (app(AgeRestrictions::class)->enabled()) {
                app(AgeRestrictions::class)->ensureAdmits($this->newQuery()->useWritePdo()->find($this->getKey()), $user);
            }

            /** @var JoinRequest|null $request */
            $request = $this->pendingJoinRequests()
                ->whereRequester($user)
                ->latest('id')
                ->first();

            if ($request) {
                if ($invite) {
                    $request->forceFill([
                        'invite_id' => $invite->getKey(),
                        'data' => JoinRequestData::fromInvite($invite)->toArray(),
                    ])->save();
                }

                return $request->refresh();
            }

            /** @var JoinRequest $created */
            $created = $this->joinRequests()->create([
                'requester_id' => $user->getKey(),
                'requester_type' => $user->getMorphClass(),
                'invite_id' => $invite?->getKey(),
                'data' => $invite ? JoinRequestData::fromInvite($invite)->toArray() : null,
            ]);

            return $created;
        });
    }

    public function acceptPendingJoinRequest(Model|Authenticatable $user, Model|Authenticatable|null $reviewedBy = null, bool $markInviteUsed = false): ?JoinRequest
    {
        return WriteTransaction::run($this->conversation ?? $this, function () use ($user, $reviewedBy, $markInviteUsed): ?JoinRequest {
            $requests = $this->pendingJoinRequestsOf($user);
            $request = $requests->first();

            if (! $request) {
                return null;
            }

            // Every pending row of this user, so that no duplicate stays in the list.
            $requests->each(fn (JoinRequest $pending) => $pending->approve($reviewedBy));

            if ($markInviteUsed && $request->invite?->isActive()) {
                $request->invite->markUsed();
            }

            return $request->refresh();
        });
    }

    public function dismissPendingJoinRequest(Model|Authenticatable $user, Model|Authenticatable|null $reviewedBy = null): ?JoinRequest
    {
        return WriteTransaction::run($this->conversation ?? $this, function () use ($user, $reviewedBy): ?JoinRequest {
            $requests = $this->pendingJoinRequestsOf($user);
            $requests->each(fn (JoinRequest $pending) => $pending->dismiss($reviewedBy));

            return $requests->first()?->refresh();
        });
    }

    /**
     * Newest first, locked. More than one only if they were stored before requests took turns.
     *
     * @return Collection<int, JoinRequest>
     */
    private function pendingJoinRequestsOf(Model|Authenticatable $user): Collection
    {
        /** @var Collection<int, JoinRequest> $requests */
        $requests = $this->pendingJoinRequests()
            ->whereRequester($user)
            ->with('invite')
            ->latest('id')
            ->get();

        return $requests;
    }

    public function clearJoinRequest(Model|Authenticatable $user, Model|Authenticatable|null $reviewedBy = null, bool $markInviteUsed = false): ?JoinRequest
    {
        return $this->acceptPendingJoinRequest($user, $reviewedBy, $markInviteUsed);
    }

    /** @param Builder<Group> $query */
    public function scopeOfType(Builder $query, string $type): void
    {
        $query->where('type', $type);
    }
}
