<?php

namespace App\Moderation;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Services\Account\ProfileDetails;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Setting;
use Wirechat\Wirechat\Support\Countries;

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
    public const array AUDIENCES = [AnnouncementAudience::All->value, AnnouncementAudience::Locale->value, AnnouncementAudience::Country->value, AnnouncementAudience::Group->value];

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

    /** The audience value as read: a language by its name, a country with its flag, a group by its number. */
    public function audienceValueLabel(): string
    {
        $value = (string) $this->audience_value;

        return match ($this->audience) {
            AnnouncementAudience::Locale->value => SetLocale::LOCALES[$value] ?? $value,
            AnnouncementAudience::Country->value => Countries::label($value),
            default => $value,
        };
    }

    /** @return Builder<User> the accounts it is meant for */
    public function audienceQuery(): Builder
    {
        $users = User::query()->scopes(['verified']);

        return match ($this->audience) {
            AnnouncementAudience::Locale->value => ProfileDetails::available() ? $users->whereHas('profile', fn (Builder $profile) => $profile->where('locale', $this->audience_value)) : $users->whereRaw('0'),
            AnnouncementAudience::Country->value => ProfileDetails::available() ? $users->whereHas('profile', fn (Builder $profile) => $profile->where('country_code', $this->audience_value)) : $users->whereRaw('0'),
            AnnouncementAudience::Group->value => $users->whereIn('id', Wirechat::participantModelClass()::query()->where('participantable_type', (new User)->getMorphClass())
                ->whereIn('conversation_id', Wirechat::groupModelClass()::query()->whereKey((int) $this->audience_value)->select('conversation_id'))->select('participantable_id')),
            default => $users,
        };
    }

    /**
     * Who read each of the sent announcements, with three queries for all of them.
     * "readers" counts each account once, whatever the channels; "chat" those whose
     * read mark passed the message; the others are what pressed the button there.
     *
     * @param  list<int>  $ids
     * @return array<int, array{readers: int, confirmations: int, channels: array<string, int>}>
     */
    public static function readNumbers(array $ids): array
    {
        $numbers = array_fill_keys($ids, ['readers' => 0, 'confirmations' => 0, 'channels' => []]);

        if ($ids === []) {
            return $numbers;
        }

        $reads = static fn (): QueryBuilder => DB::table('announcement_reads')->whereIn('announcement_id', $ids);

        foreach ($reads()->selectRaw('announcement_id, channel, count(*) as total')->groupBy('announcement_id', 'channel')->get() as $row) {
            $numbers[$row->announcement_id]['channels'][$row->channel] = (int) $row->total;
            $numbers[$row->announcement_id]['confirmations'] += (int) $row->total;
        }

        foreach (self::readInChat($ids)->selectRaw('delivery.announcement_id as id, count(*) as total')->groupBy('delivery.announcement_id')->get() as $row) {
            $numbers[$row->id]['channels']['chat'] = (int) $row->total;
        }

        $readers = $reads()->select('announcement_id', 'user_id')->union(self::readInChat($ids)->select('delivery.announcement_id', 'delivery.user_id'));

        foreach (DB::query()->fromSub($readers, 'readers')->selectRaw('announcement_id, count(*) as total')->groupBy('announcement_id')->get() as $row) {
            $numbers[$row->announcement_id]['readers'] = (int) $row->total;
        }

        return $numbers;
    }

    /**
     * Recipients whose read mark in the chat passed the message. Those who switched
     * read receipts off are left out: nobody is told when they read.
     *
     * @param  list<int>  $ids
     */
    private static function readInChat(array $ids): QueryBuilder
    {
        $message = new (Wirechat::messageModelClass());
        $member = new (Wirechat::participantModelClass());
        $type = (new User)->getMorphClass();

        return DB::table('announcement_messages as delivery')->whereIn('delivery.announcement_id', $ids)
            ->join($message->getTable().' as sent', 'sent.id', '=', 'delivery.message_id')
            ->join($member->getTable().' as reader', static fn ($join) => $join->on('reader.conversation_id', '=', 'sent.conversation_id')
                ->on('reader.participantable_id', '=', 'delivery.user_id')->where('reader.participantable_type', $type))
            ->whereColumn('reader.conversation_read_at', '>=', 'sent.created_at')
            ->whereNotExists(Setting::query()->scopes(['withReadReceiptsOff'])->where('owner_type', $type)->whereColumn('owner_id', 'delivery.user_id')->toBase());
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
