<?php

namespace App\Models;

use App\Admin\RoleAssignment;
use App\Moderation\Restrictable;
use App\Services\Account\Discovery;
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
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\Privacy;
use Wirechat\Wirechat\Support\Like;
use Wirechat\Wirechat\Traits\InteractsWithWirechat;

/**
 * @property string $name
 * @property string $email
 */
class User extends Authenticatable implements MustVerifyEmail, WirechatUser
{
    use HasFactory, Notifiable;
    use InteractsWithWirechat {
        isOwnWirechatIdentifier as isOwnEmailOrUsername;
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
        'is_staff',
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
        // A new account has no case: said in memory only, the column has its default.
        static::created(static function (self $user): void {
            $user->setAttribute('has_cases', false);
            $user->syncOriginalAttribute('has_cases');
        });

        static::deleted(static function (self $user) {
            if ($path = ProfilePhoto::path($user)) {
                $user->getConnection()->afterCommit(static fn () => ProfilePhoto::delete($path));
            }
        });
    }

    public function getCoverUrlAttribute(): ?string
    {
        $path = ProfilePhoto::path($this);

        return $path && app(Privacy::class)->showsPhoto($this) ? route('profile.photo', ['owner' => $this->getKey(), 'version' => pathinfo($path, PATHINFO_FILENAME)], absolute: false) : null;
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

    /** The phone number finds an account too. */
    public function isOwnWirechatIdentifier(string $needle): bool
    {
        if ($this->isOwnEmailOrUsername($needle)) {
            return true;
        }

        $phone = Discovery::available() ? Discovery::normalise($needle) : null;

        return $phone !== null && $phone === app(Discovery::class)->phone($this);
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
        return $this->hasVerifiedEmail() && ! $this->isBlocked()
            && ($this->isAdministrator() || $this->staffAbilities() !== []);
    }

    /** Whether the administration lets this account do one kind of thing (see Abilities). */
    public function canAdminister(string $ability): bool
    {
        return $this->mayAdminister() && ($this->isAdministrator() || in_array($ability, $this->staffAbilities(), true));
    }

    /** An administrator or the holder of a role: neither can be restricted or removed. */
    public function isStaff(): bool
    {
        return $this->isAdministrator() || $this->staffAbilities() !== [];
    }

    /** @return list<string> What the roles held now allow. No query for an account without a role. */
    public function staffAbilities(): array
    {
        if (! ($this->getAttributes()['is_staff'] ?? false)) {
            return [];
        }

        return once(fn (): array => RoleAssignment::query()->scopes(['current'])->where('user_id', $this->getKey())->with('role')->get()
            ->flatMap(static fn (RoleAssignment $held): array => $held->role->abilities ?? [])->unique()->values()->all());
    }

    /** What the journal calls the person who acted. */
    public function adminRole(): ?string
    {
        if ($this->isAdministrator()) {
            return 'owner';
        }

        $held = $this->staffAbilities() === [] ? null
            : RoleAssignment::query()->scopes(['current'])->where('user_id', $this->getKey())->with('role')->oldest('id')->first();

        $role = $held?->role;

        return $role === null ? null : ($role->key ?? $role->name);
    }

    /** Listed in ADMIN_EMAILS (config/admin.php). */
    public function isAdministrator(): bool
    {
        return in_array(Str::lower((string) $this->email), (array) config('admin.emails', []), true);
    }

    /** @param Builder<User> $query */
    public function scopeUnverified(Builder $query): void
    {
        $query->whereNull('email_verified_at');
    }

    /** Accounts whose name or address holds the text. @param Builder<covariant Model> $query */
    public function scopeNameOrEmailContains(Builder $query, string $needle): void
    {
        $query->where(static function (Builder $match) use ($needle): void {
            Like::orWhereContains($match, 'name', $needle);
            Like::orWhereContains($match, 'email', $needle);
        });
    }
}
