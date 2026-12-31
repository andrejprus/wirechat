<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Models\User;
use App\Moderation\Removal;
use App\Moderation\ViewerZone;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\Friends;
use Wirechat\Wirechat\Services\Privacy;
use Wirechat\Wirechat\Settings\UserSettings;
use Wirechat\Wirechat\Support\Mute;

/**
 * Birthdays and anniversaries of acquaintance of the people an account has an
 * accepted private chat with, for today and tomorrow in its own time zone.
 * Nothing is scheduled: what is due is worked out when somebody asks. Of a
 * birth date only the day and month are ever used, and none is kept or cached.
 *
 * @phpstan-type Occasion array{kind: string, peer: User, conversation: int|string, years: int, today: bool, year: int, muted: bool}
 */
final class Occasions
{
    public const string BIRTHDAY = 'birthday';

    public const string ANNIVERSARY = 'anniversary';

    /** The switches, all on until the account says otherwise. */
    public const array SETTINGS = ['show_birthday', 'birthday_reminders', 'anniversary_reminders'];

    /** No notification before this hour of the recipient's day. */
    private const int NOTIFY_FROM_HOUR = 9;

    private const int CACHE_SECONDS = 900;

    private static ?bool $available = null;

    public static function available(): bool
    {
        return self::$available ??= Schema::hasTable('occasion_marks') && ProfileDetails::available();
    }

    /** @return array<string, bool> */
    public function settings(User $account): array
    {
        $stored = (array) DB::table('occasion_settings')->where('user_id', $account->getKey())->first();

        return array_combine(self::SETTINGS, array_map(static fn (string $key): bool => (bool) ($stored[$key] ?? true), self::SETTINGS));
    }

    public function set(User $account, string $setting, bool $on): void
    {
        abort_unless(in_array($setting, self::SETTINGS, true), 422);

        DB::table('occasion_settings')->updateOrInsert(['user_id' => $account->getKey()], [$setting => $on]);
    }

    /** 29 February is celebrated on 28 February in a year without it. */
    public static function fallsOn(int $month, int $day, CarbonInterface $date): bool
    {
        if ($month === 2 && $day === 29 && ! $date->isLeapYear()) {
            $day = 28;
        }

        return $date->month === $month && $date->day === $day;
    }

    /** Full years since the first day, when the date is an anniversary of it; otherwise null. */
    public static function years(CarbonInterface $first, CarbonInterface $date): ?int
    {
        $years = $date->year - $first->year;

        return $years >= 1 && self::fallsOn($first->month, $first->day, $date) ? $years : null;
    }

    /**
     * What the account is reminded of now, today's first. Blocks, bans, the
     * switches of both sides and what was dismissed are read every time.
     *
     * @return list<Occasion>
     */
    public function for(User $viewer, int|string|null $conversation = null): array
    {
        if (! self::available()) {
            return [];
        }

        $settings = $this->settings($viewer);
        if (! $settings['birthday_reminders'] && ! $settings['anniversary_reminders']) {
            return [];
        }

        $zone = ViewerZone::of($viewer);
        $today = CarbonImmutable::now($zone)->startOfDay();
        $found = Cache::remember(
            'occasions:'.$viewer->getKey().':'.$today->format('Y-m-d').':'.$zone,
            self::CACHE_SECONDS,
            fn (): array => $this->candidates($viewer, $today),
        );

        $found = array_values(array_filter($found, static fn (array $item): bool => $settings[$item['kind'].'_reminders']
            && ($conversation === null || (string) $item['conversation'] === (string) $conversation)));
        if ($found === []) {
            return [];
        }

        $ids = array_values(array_unique(array_column($found, 'peer')));
        $peers = User::query()->whereKey($ids)->whereNotNull('email_verified_at')
            ->whereNotIn('id', Removal::held('user'))->get()->keyBy->getKey();
        $hidden = DB::table('occasion_settings')->whereIn('user_id', $ids)->where('show_birthday', false)->pluck('user_id')->flip();
        $dismissed = DB::table('occasion_marks')->where('user_id', $viewer->getKey())->whereIn('peer_id', $ids)->whereNotNull('dismissed_at')
            ->get(['peer_id', 'kind', 'year'])->map(static fn (object $mark): string => $mark->kind.':'.$mark->peer_id.':'.$mark->year)->flip();
        $participants = Wirechat::participantModelClass()::query()->whereParticipantable($viewer)
            ->whereIn('conversation_id', array_column($found, 'conversation'))->get()->keyBy('conversation_id');

        $items = [];
        foreach ($found as $item) {
            $peer = $peers->get($item['peer']);
            $participant = $participants->get($item['conversation']);

            if (! $peer instanceof User || $participant === null || $peer->isBlocked()
                || ($item['kind'] === self::BIRTHDAY && ($hidden->has($peer->getKey())
                    || ! app(Privacy::class)->allows($peer, $viewer, PrivacySetting::PROFILE)))
                || $dismissed->has($this->markKind($item).':'.$peer->getKey().':'.$item['year'])
                || app(Privacy::class)->blocked($viewer, $peer)) {
                continue;
            }

            $items[] = ['peer' => $peer, 'muted' => Mute::active($participant->muted_until)] + $item;
        }

        return $items;
    }

    /**
     * The card above the chat list, or above one chat: what a screen shows of each occasion.
     *
     * @return list<array{kind: string, peer: int, today: bool, conversation: int|string, url: ?string, avatar: mixed, text: string, action: string, glyph: string}>
     */
    public function card(User $viewer, Panel $panel, int|string|null $conversation = null): array
    {
        $items = [];

        foreach ($this->for($viewer, $conversation) as $item) {
            $items[] = [
                'kind' => $item['kind'],
                'peer' => (int) $item['peer']->getKey(),
                'today' => $item['today'],
                'conversation' => $item['conversation'],
                'url' => $panel->chatUrl($item['conversation']),
                'avatar' => $item['peer']->wirechat_avatar_url,
                'text' => $this->sentence($item),
                'action' => $item['kind'] === self::BIRTHDAY ? 'congratulate' : 'write',
                'glyph' => $item['kind'] === self::BIRTHDAY ? 'cake' : 'heart',
            ];
        }

        return $items;
    }

    public function dismiss(User $viewer, string $kind, int $peer): void
    {
        // Only what is on the account's own card: the browser names it, so it is looked up.
        foreach ($this->for($viewer) as $item) {
            if ($item['kind'] === $kind && (int) $item['peer']->getKey() === $peer) {
                $this->mark($viewer, $item, 'dismissed_at');
            }
        }
    }

    /** The Android app notifies from its own feed, so its web view is told nothing. */
    public static function announcesInBrowser(string $userAgent): bool
    {
        return ! str_contains($userAgent, '; wv)');
    }

    /**
     * What a browser should announce now. Each occasion is handed out once.
     *
     * @return list<array<string, mixed>>
     */
    public function browserNotifications(User $viewer, Panel $panel): array
    {
        $settings = Wirechat::settings($viewer);

        return array_map(function (array $item) use ($viewer, $settings, $panel): array {
            $notice = $this->notice($viewer, $item, $settings);

            return [
                'entry' => 'occasion-'.$item['kind'].'-'.$item['peer']->getKey().'-'.$item['year'],
                'conversation' => $item['conversation'],
                'url' => $panel->chatUrl($item['conversation']),
                'panel' => $panel->getId(),
                'title' => $notice['title'],
                'body' => $notice['body'],
                'icon' => $notice['avatar'],
                'content' => $notice['content'],
                'sound' => $settings->sound_enabled,
            ];
        }, $this->claim($viewer));
    }

    /**
     * Today's occasions this account should be told about now, each handed out
     * once: whoever asks first, on any of its pages, announces it.
     *
     * @return list<Occasion>
     */
    public function claim(User $viewer): array
    {
        return array_values(array_filter(
            $this->due($viewer, Wirechat::settings($viewer)),
            fn (array $item): bool => $this->mark($viewer, $item, 'notified_at'),
        ));
    }

    /**
     * The entries of the device feed. The device announces each id once and
     * clears it when it is no longer listed.
     *
     * @return list<array<string, mixed>>
     */
    public function deviceNotifications(User $viewer, UserSettings $settings, bool $keepsOffLockScreen): array
    {
        $items = $this->due($viewer, $settings);
        if ($items === []) {
            return [];
        }

        $panel = Wirechat::currentPanel();
        $at = (int) CarbonImmutable::now(ViewerZone::of($viewer))->setTime(self::NOTIFY_FROM_HOUR, 0)->getTimestampMs();

        return array_map(function (array $item) use ($viewer, $settings, $keepsOffLockScreen, $panel, $at): array {
            $notice = $this->notice($viewer, $item, $settings);
            $id = 'occasion-'.$item['kind'].'-'.$item['peer']->getKey().'-'.$item['year'];

            return [
                'id' => $id,
                'path' => parse_url($panel->chatUrl($item['conversation']), PHP_URL_PATH),
                'title' => $notice['title'],
                'group' => false,
                'unread' => 1,
                'sound' => $settings->sound_enabled,
                'avatar' => $notice['avatar'],
                'secret' => $notice['content'] === 'hidden' && $keepsOffLockScreen,
                'mode' => $notice['content'],
                'messages' => [['id' => $id, 'sender' => $notice['title'], 'avatar' => $notice['avatar'], 'text' => $notice['body'], 'at' => $at]],
            ];
        }, $items);
    }

    /**
     * What a notification says, by what the account lets a screen show.
     *
     * @param  Occasion  $item
     * @return array{title: string, body: string, avatar: ?string, content: string}
     */
    public function notice(User $viewer, array $item, UserSettings $settings): array
    {
        $content = $settings->notificationContent();

        if ($content->isAnonymous()) {
            return ['title' => (string) config('app.name'), 'body' => __('account::occasions.anonymous'), 'avatar' => null, 'content' => $content->value];
        }

        return [
            'title' => (string) $item['peer']->wirechat_name,
            'body' => $this->sentence($item),
            'avatar' => $item['peer']->wirechat_avatar_url,
            'content' => $content->value,
        ];
    }

    /** @param  Occasion  $item */
    public function sentence(array $item): string
    {
        $key = 'account::occasions.'.$item['kind'].'_'.($item['today'] ? 'today' : 'tomorrow');
        $replace = ['name' => (string) $item['peer']->wirechat_name];

        return $item['kind'] === self::ANNIVERSARY ? trans_choice($key, $item['years'], $replace) : __($key, $replace);
    }

    /**
     * Today's occasions that may make a sound: the account's notification
     * switches, the hour and the mute of the chat all apply.
     *
     * @return list<Occasion>
     */
    private function due(User $viewer, UserSettings $settings): array
    {
        if (! self::available() || ! $settings->notifications_enabled || ! $settings->direct_message_notifications_enabled
            || CarbonImmutable::now(ViewerZone::of($viewer))->hour < self::NOTIFY_FROM_HOUR) {
            return [];
        }

        return array_values(array_filter($this->for($viewer), static fn (array $item): bool => $item['today'] && ! $item['muted']));
    }

    /**
     * @param  Occasion  $item
     * @return bool Whether this call was the one that set the time.
     */
    private function mark(User $viewer, array $item, string $column): bool
    {
        $key = ['user_id' => $viewer->getKey(), 'peer_id' => $item['peer']->getKey(), 'kind' => $this->markKind($item), 'year' => $item['year']];
        DB::table('occasion_marks')->insertOrIgnore($key);

        return DB::table('occasion_marks')->where($key)->whereNull($column)->update([$column => now()]) === 1;
    }

    /**
     * Hiding the notice of the day before must not hide the day itself.
     *
     * @param  array{kind: string, today: bool, ...}  $item
     */
    private function markKind(array $item): string
    {
        return $item['today'] ? $item['kind'] : $item['kind'].'_eve';
    }

    /**
     * What falls on today or tomorrow, by date alone.
     *
     * @return list<array{kind: string, peer: int, conversation: int|string, years: int, today: bool, year: int}>
     */
    private function candidates(User $viewer, CarbonImmutable $today): array
    {
        $partners = $this->partners($viewer);
        if ($partners->isEmpty()) {
            return [];
        }

        $accounts = User::query()->whereKey($partners->keys()->all())->with('profile')->get();
        $found = [];

        foreach ([$today, $today->addDay()] as $date) {
            foreach ($accounts as $account) {
                $chat = $partners[$account->getKey()];
                $item = ['peer' => (int) $account->getKey(), 'conversation' => $chat['conversation'], 'today' => $date->equalTo($today), 'year' => $date->year];
                $born = BirthDate::of($account);

                if ($born !== null && self::fallsOn($born->month, $born->day, $date)) {
                    $found[] = ['kind' => self::BIRTHDAY, 'years' => 0] + $item;
                }

                if (($years = self::years($chat['since']->setTimezone($today->getTimezone()), $date)) !== null) {
                    $found[] = ['kind' => self::ANNIVERSARY, 'years' => $years] + $item;
                }
            }
        }

        return $found;
    }

    /**
     * The confirmed friends (see Friends) whose chat the account still has.
     *
     * @return Collection<int, array{conversation: int|string, since: CarbonImmutable}> Keyed by account.
     */
    public function partners(User $viewer): Collection
    {
        $partners = [];
        foreach (app(Friends::class)->of($viewer, static fn ($query) => $query->withoutDeleted()) as $friend) {
            $conversation = $friend['conversation'];
            // Where messages disappear, the oldest one left says nothing about the start.
            $first = $conversation->disappearing_duration || ! $friend['first'] ? $conversation->created_at : $friend['first'];
            $partners[(int) $friend['id']] = [
                'conversation' => $conversation->id,
                'since' => CarbonImmutable::parse($first, config('app.timezone')),
            ];
        }

        return collect($partners);
    }
}
