<?php

namespace App\Models;

use App\Moderation\Enforcement;
use App\Moderation\Restrictable;
use App\Services\Account\Nicknames;
use App\Services\Account\ProfileDetails;
use App\Services\Account\ProfilePhoto;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Contracts\WirechatUser;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\Privacy;
use Wirechat\Wirechat\Traits\InteractsWithWirechat;

/**
 * @property string $name
 * @property string $email
 */
class User extends Authenticatable implements MustVerifyEmail, WirechatUser
{
    use HasFactory, Notifiable;
    use InteractsWithWirechat {
        canAccessConversation as private canAccessOwnConversation;
    }
    use Restrictable;

    /** @var array<string, array<int, string>> */
    public static array $wirechatMessageDenyList = [];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    #[\Override]
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization. The email address
     * is hidden too: other people must not receive it.
     *
     * @var list<string>
     */
    #[\Override]
    protected $hidden = [
        'profile',
        'avatar_url',
        'email',
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    #[\Override]
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * since you have a non-standard namespace;
     * the resolver cannot guess the correct namespace for your Factory class.
     * so we exlicilty tell it the correct namespace
     */
    protected static function newFactory()
    {
        return UserFactory::new();
    }

    #[\Override]
    protected static function booted(): void
    {
        static::created(Nicknames::assign(...));

        static::deleted(static function (self $user) {
            if ($path = ProfilePhoto::path($user)) {
                $user->getConnection()->afterCommit(static fn () => ProfilePhoto::delete($path));
            }
        });
    }

    /** A group closed by an administrator opens to nobody. */
    public function canAccessConversation(Conversation $conversation): bool
    {
        return ! app(Enforcement::class)->closed($conversation) && $this->canAccessOwnConversation($conversation);
    }

    public function getCoverUrlAttribute(): ?string
    {
        $path = ProfilePhoto::path($this);

        return $path && app(Privacy::class)->showsPhoto($this) ? route('profile.photo', ['owner' => $this->getKey(), 'version' => basename($path, '.jpg')], absolute: false) : null;
    }

    public function wireChatProfileUrl(): ?string
    {
        return null;
    }

    /** @param Builder<covariant Model> $query */
    public function scopeVerified(Builder $query): void
    {
        $query->whereNotNull('email_verified_at');
    }

    /** @return HasOne<UserProfile, $this> */
    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function getWirechatUsernameAttribute(): ?string
    {
        return $this->hasNickname() ? $this->profile?->username : null;
    }

    /** Nicknames are kept for the accounts of this table, once it has its profiles. */
    private function hasNickname(): bool
    {
        return $this->getTable() === (new self)->getTable() && ProfileDetails::availableForDisplay(request());
    }

    /** @return list<string> */
    public static function wirechatIdentityRelations(): array
    {
        return app(static::class)->hasNickname() ? ['profile'] : [];
    }

    /** @param Builder<covariant Model> $query */
    public function applyWirechatUsernameSearch(Builder $query, string $needle): void
    {
        if ($this->hasNickname()) {
            $query->orWhereHas('profile', static function (Builder $profile) use ($needle): void {
                // Keep the OR inside the correlated relationship constraint.
                $profile->scopes(['usernameContains' => [$needle]]);
            });
        }
    }

    public function getDisplayNameAttribute(): ?string
    {

        return $this->name ?? 'user';

    }

    #[\Override]
    public function canCreateGroups(): bool
    {
        return $this->hasVerifiedEmail() == true;
    }

    #[\Override]
    public function canCreateChats(): bool
    {
        return $this->hasVerifiedEmail() == true;
    }

    public function canSendMessageTo(Model $recipient): bool
    {
        $deniedRecipients = static::$wirechatMessageDenyList[(string) $this->getKey()] ?? [];

        return ! in_array((string) $recipient->getKey(), $deniedRecipients, true)
            && ! app(Privacy::class)->blocked($this, $recipient);
    }

    #[\Override]
    public function canAccessWirechatPanel(Panel $panel): bool
    {
        // A chat panel named "admin" is for administrators only.
        return $this->hasVerifiedEmail() && ! $this->isBlocked()
            && ($panel->getId() !== 'admin' || $this->isAdministrator());
    }

    /** Who may use the pages under /admin. */
    public function mayAdminister(): bool
    {
        return $this->hasVerifiedEmail() && ! $this->isBlocked() && $this->isAdministrator();
    }

    /** Whether the administration lets this account do one kind of thing (see Abilities). */
    public function canAdminister(string $ability): bool
    {
        return $this->mayAdminister();
    }

    /** What the journal calls the person who acted. */
    public function adminRole(): ?string
    {
        return $this->isAdministrator() ? 'owner' : null;
    }

    /** Listed in ADMIN_EMAILS (config/admin.php). */
    public function isAdministrator(): bool
    {
        return in_array(Str::lower((string) $this->email), (array) config('admin.emails', []), true);
    }
}
