<?php

namespace App\Moderation;

use App\Models\User;
use App\Services\Account\ProfileDetails;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * Something told to many accounts. A draft until sent.
 *
 * @property int $id
 * @property array<string, string> $titles
 * @property array<string, string> $bodies
 * @property string $audience
 * @property string|null $audience_value
 * @property list<string> $channels
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property int $importance
 * @property bool $needs_confirmation
 * @property Carbon|null $sent_at
 * @property int $recipients
 * @property int $created_by
 */
class Announcement extends Model
{
    public const array AUDIENCES = ['all', 'locale', 'country', 'group'];

    public const array CHANNELS = ['banner', 'chat', 'mail'];

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = ['titles' => 'array', 'bodies' => 'array', 'channels' => 'array', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'sent_at' => 'datetime', 'needs_confirmation' => 'boolean'];

    public function title(?string $locale = null): string
    {
        return $this->translated($this->titles, $locale);
    }

    public function body(?string $locale = null): string
    {
        return $this->translated($this->bodies, $locale);
    }

    /** @return Builder<User> the accounts it is meant for */
    public function audienceQuery(): Builder
    {
        $users = User::query()->scopes(['verified']);

        return match ($this->audience) {
            'locale' => ProfileDetails::available() ? $users->whereHas('profile', fn (Builder $profile) => $profile->where('locale', $this->audience_value)) : $users->whereRaw('0'),
            'country' => ProfileDetails::available() ? $users->whereHas('profile', fn (Builder $profile) => $profile->where('country_code', $this->audience_value)) : $users->whereRaw('0'),
            'group' => $users->whereIn('id', Wirechat::participantModelClass()::query()->where('participantable_type', (new User)->getMorphClass())
                ->whereIn('conversation_id', Wirechat::groupModelClass()::query()->whereKey((int) $this->audience_value)->select('conversation_id'))->select('participantable_id')),
            default => $users,
        };
    }

    public function reads(): int
    {
        return DB::table('announcement_reads')->where('announcement_id', $this->id)->count();
    }

    /** @param array<string, string> $texts */
    private function translated(array $texts, ?string $locale): string
    {
        return $texts[$locale ?? app()->getLocale()] ?? $texts[(string) config('app.fallback_locale')] ?? (string) reset($texts);
    }

    /** @param Builder<Announcement> $query */
    public function scopeDraft(Builder $query): void
    {
        $query->whereNull('sent_at');
    }

    /** @param Builder<Announcement> $query */
    public function scopeSent(Builder $query): void
    {
        $query->whereNotNull('sent_at');
    }

    /** Sent and not over. @param Builder<Announcement> $query */
    public function scopeRunning(Builder $query): void
    {
        $query->scopes(['sent'])->where(static fn (Builder $ends) => $ends->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }
}
