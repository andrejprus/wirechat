<?php

namespace App\Moderation;

use App\Models\User;
use App\Services\Account\ProfileDetails;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Setting;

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

    /** Accounts that read it on any channel, each counted once. */
    public function reads(): int
    {
        $said = DB::table('announcement_reads')->where('announcement_id', $this->id)->select('user_id');

        return DB::query()->fromSub($said->union($this->readInChat()), 'readers')->count();
    }

    /** Those who pressed the button, on a banner or a letter's page. */
    public function confirmations(): int
    {
        return DB::table('announcement_reads')->where('announcement_id', $this->id)->count();
    }

    /** @return array<string, int> channel => accounts, for the channels that can be counted */
    public function readsByChannel(): array
    {
        $said = DB::table('announcement_reads')->where('announcement_id', $this->id)->selectRaw('channel, count(*) as total')->groupBy('channel')->pluck('total', 'channel');
        $counts = [];

        foreach ($this->channels as $channel) {
            $counts[$channel] = $channel === 'chat' ? $this->readInChat()->count() : (int) ($said[$channel] ?? 0);
        }

        return $counts;
    }

    /**
     * Recipients whose read mark in the chat passed the message. Those who switched
     * read receipts off are left out: nobody is told when they read.
     */
    private function readInChat(): QueryBuilder
    {
        $message = new (Wirechat::messageModelClass());
        $member = new (Wirechat::participantModelClass());
        $type = (new User)->getMorphClass();

        return DB::table('announcement_messages as delivery')->where('delivery.announcement_id', $this->id)
            ->join($message->getTable().' as sent', 'sent.id', '=', 'delivery.message_id')
            ->join($member->getTable().' as reader', static fn ($join) => $join->on('reader.conversation_id', '=', 'sent.conversation_id')
                ->on('reader.participantable_id', '=', 'delivery.user_id')->where('reader.participantable_type', $type))
            ->whereColumn('reader.conversation_read_at', '>=', 'sent.created_at')
            ->whereNotExists(Setting::query()->scopes(['withReadReceiptsOff'])->where('owner_type', $type)->whereColumn('owner_id', 'delivery.user_id')->toBase())
            ->select('delivery.user_id');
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
