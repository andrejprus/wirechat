<?php

namespace Database\Seeders;

use App\Models\User;
use App\Moderation\AccountRequest;
use App\Moderation\AdminNote;
use App\Moderation\Announcement;
use App\Moderation\Appeal;
use App\Moderation\Journal;
use App\Moderation\Reasons;
use App\Moderation\Removal;
use App\Moderation\Report;
use App\Moderation\Restriction;
use App\Moderation\Restrictions;
use App\Moderation\SignIn;
use App\Moderation\Template;
use App\Services\Admin\AccountRemoval;
use App\Services\Admin\AppealDecisions;
use App\Services\Banners;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * Invented records so that every list and chart of the administration has
 * something to show: `php artisan db:seed --class=AdminDataSeeder`.
 *
 * Only accounts it creates itself are restricted, reported or binned. Nothing
 * that was there before is changed, nothing is sent or queued. What it created
 * is written down, and `php artisan admin:remove-seeded-data` removes exactly
 * that. A second run adds nothing.
 */
class AdminDataSeeder extends Seeder
{
    /** Where the list of created rows is kept, in app_settings. */
    private const string LEDGER = 'seed.admin_data';

    private const string DOMAIN = '@admin-data.example.test';

    private const int ACCOUNTS = 40;

    /** Tables the application writes on its own, and the one that holds the list. */
    private const array IGNORED = ['app_settings', 'cache', 'cache_locks', 'failed_jobs', 'geoip_places', 'geoip_ranges', 'job_batches', 'jobs', 'migrations', 'sessions', 'user_sessions'];

    private const array NAMES = [
        'Ada Berg', 'Boris Lind', 'Clara Novak', 'Daniel Ozola', 'Elena Weiss', 'Felix Moreau', 'Greta Kask', 'Hugo Santos',
        'Ines Petrova', 'Jonas Varga', 'Katja Holm', 'Liam Doyle', 'Mila Sorokina', 'Nils Aker', 'Olga Kranz', 'Pavel Horak',
        'Quentin Roy', 'Rasa Jankute', 'Stefan Dahl', 'Tina Kovac', 'Ugo Ferri', 'Vera Liepa', 'Wiktor Zak', 'Xenia Popa',
        'Yusuf Kaya', 'Zofia Mazur', 'Anton Ruud', 'Bianca Conti', 'Cyril Blanc', 'Dora Szabo', 'Emil Strand', 'Frida Ek',
        'Gustav Pohl', 'Hanna Saar', 'Igor Belov', 'Julia Nemeth', 'Karl Ostby', 'Lena Frank', 'Marek Cerny', 'Nora Vik',
    ];

    private Carbon $now;

    /** @var list<User> */
    private array $accounts = [];

    private int $next = 3;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->say('Nothing seeded: the environment is not local or testing.');

            return;
        }

        // Nothing leaves the process.
        Mail::fake();
        Notification::fake();
        Queue::fake();
        config(['broadcasting.default' => 'null']);
        $this->now = now();

        try {
            $created = WriteTransaction::run(new User, function (): ?array {
                if (DB::table('app_settings')->where('key', self::LEDGER)->exists()) {
                    return null;
                }

                if (User::query()->where('email', 'like', '%'.self::DOMAIN)->exists()) {
                    throw new RuntimeException('Accounts of this seeder exist without their list. Nothing was added.');
                }

                $before = $this->snapshot();
                $this->seed();
                $created = $this->added($before, $this->snapshot());
                DB::table('app_settings')->insert([
                    'key' => self::LEDGER, 'value' => json_encode($created, JSON_THROW_ON_ERROR), 'updated_at' => $this->now,
                ]);

                return $created;
            }, attempts: 1);
        } finally {
            Carbon::setTestNow();
        }

        if ($created === null) {
            $this->say('Already seeded: nothing was added.');

            return;
        }

        app(Banners::class)->changed();

        foreach ($created as $table => $rows) {
            $this->say(str_pad($table, 32).count($rows));
        }

        $restricted = User::query()->where('email', 'like', '%'.self::DOMAIN)->where('has_cases', true)->orderBy('id')->pluck('email');
        $this->say('Restricted accounts ('.$restricted->count().'): '.$restricted->implode(', '));
        $this->say('Remove with: php artisan admin:remove-seeded-data');
    }

    /**
     * Deletes the rows the list names and nothing else by name.
     *
     * @return array<string, int> table => rows deleted
     */
    public static function remove(): array
    {
        $deleted = WriteTransaction::run(new User, static function (): array {
            $value = DB::table('app_settings')->where('key', self::LEDGER)->value('value');

            if ($value === null) {
                return [];
            }

            DB::statement('PRAGMA defer_foreign_keys = ON');
            $deleted = [];

            foreach (array_reverse(json_decode((string) $value, true, flags: JSON_THROW_ON_ERROR), true) as $table => $rows) {
                $deleted[$table] = 0;

                foreach (array_chunk($rows, 200) as $chunk) {
                    $deleted[$table] += DB::table($table)->where(static function ($any) use ($chunk): void {
                        foreach ($chunk as $key) {
                            $any->orWhere(static fn ($one) => $one->where($key));
                        }
                    })->delete();
                }
            }

            DB::table('app_settings')->where('key', self::LEDGER)->delete();

            return $deleted;
        }, attempts: 1);

        app(Banners::class)->changed();

        return $deleted;
    }

    /** @return array<string, array<string, array{key: array<string, mixed>, hash: string}>> */
    private function snapshot(): array
    {
        $tables = [];

        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            if (in_array($table, self::IGNORED, true) || str_starts_with($table, 'sqlite_')) {
                continue;
            }

            $primary = collect(Schema::getIndexes($table))->firstWhere('primary', true)['columns']
                ?? throw new RuntimeException("Table {$table} has no primary key to remember rows by.");
            $tables[$table] = [];

            foreach (DB::table($table)->get() as $row) {
                $row = (array) $row;
                $key = array_intersect_key($row, array_flip($primary));
                $tables[$table][json_encode($key, JSON_THROW_ON_ERROR)] = ['key' => $key, 'hash' => md5(serialize($row))];
            }
        }

        return $tables;
    }

    /**
     * The keys of the new rows. Fails, and so rolls everything back, when a row
     * that was there before is gone or different.
     *
     * @param  array<string, array<string, array{key: array<string, mixed>, hash: string}>>  $before
     * @param  array<string, array<string, array{key: array<string, mixed>, hash: string}>>  $after
     * @return array<string, list<array<string, mixed>>>
     */
    private function added(array $before, array $after): array
    {
        $added = [];

        foreach ($after as $table => $rows) {
            foreach ($before[$table] as $key => $row) {
                if (($rows[$key]['hash'] ?? null) !== $row['hash']) {
                    throw new RuntimeException("A row of {$table} that was there before would change: {$key}.");
                }
            }

            if ($new = array_values(array_column(array_diff_key($rows, $before[$table]), 'key'))) {
                $added[$table] = $new;
            }
        }

        return $added;
    }

    private function seed(): void
    {
        $this->accounts();
        $groups = $this->groups();
        $reports = $this->reports($groups);
        $this->cases($groups, $reports);
        $this->appeals();
        $this->bin();
        $this->announcements($groups);
        $this->requests();
        $this->approvals();
        $this->signIns();
        $this->notes();
    }

    /** Backdates what follows. */
    private function at(int $daysAgo, int $hour = 12): Carbon
    {
        $time = $this->now->copy()->subDays($daysAgo)->setTime($hour, ($daysAgo * 7) % 60);
        Carbon::setTestNow($time->min($this->now));

        return now();
    }

    private function present(): void
    {
        Carbon::setTestNow($this->now);
    }

    private function accounts(): void
    {
        $places = [['en', 'GB', 'London'], ['de', 'DE', 'Berlin'], ['lt', 'LT', 'Vilnius'], ['ru', 'LV', 'Riga'], ['fr', 'FR', 'Lyon'], ['es', 'ES', 'Madrid'], ['pl', 'PL', 'Krakow']];

        foreach (self::NAMES as $index => $name) {
            // The first three act as moderators: oldest, without a role or a right.
            $this->at($index < 3 ? 200 : 4 + (($index * 37) % 180), 9 + $index % 10);
            $user = User::query()->create([
                'name' => $name, 'email' => sprintf('account-%02d', $index + 1).self::DOMAIN,
                'password' => Str::password(32), 'email_verified_at' => now(),
            ]);
            [$locale, $country, $city] = $places[$index % count($places)];
            $user->profile()->updateOrCreate([], ['locale' => $locale, 'country_code' => $country, 'city' => $city]);
            $this->accounts[] = $user;
        }

        assert(count($this->accounts) === self::ACCOUNTS);
    }

    private function moderator(int $number): User
    {
        return $this->accounts[$number % 3];
    }

    /** An account that has no case yet, past the moderators. */
    private function subject(): User
    {
        return $this->accounts[$this->next++];
    }

    private function reason(int $number): string
    {
        $codes = array_values(array_diff(Reasons::available(), [Reasons::OTHER]));

        return $codes[($number * 11) % count($codes)];
    }

    /** @return list<Group> */
    private function groups(): array
    {
        $groups = [];

        foreach (['Seeded: city walks', 'Seeded: book club', 'Seeded: marketplace'] as $number => $name) {
            $this->at(170 - $number * 30);
            $conversation = $this->accounts[$number + 3]->createGroup($name, 'Invented for the administration.');

            for ($member = 0; $member < 10; $member++) {
                $this->at(max(1, 135 - $number * 25 - $member * 11), 10 + $member % 8);
                $account = $this->accounts[6 + ($number * 9 + $member) % (self::ACCOUNTS - 6)];
                $conversation->addParticipant($account);

                if ($member % 7 === 3) {
                    $this->at(max(0, 100 - $number * 25 - $member * 5));
                    $account->exitConversation($conversation);
                }
            }

            $groups[] = $conversation->group()->firstOrFail();
        }

        $this->present();

        return $groups;
    }

    /**
     * @param  list<Group>  $groups
     * @return list<Report>
     */
    private function reports(array $groups): array
    {
        $reports = [];

        for ($number = 0; $number < 48; $number++) {
            $days = ($number * 13) % 175 + 1;
            $status = Report::STATUSES[$number % 4];
            $handled = in_array($status, ['resolved', 'rejected'], true);
            $about = $this->accounts[3 + ($number * 5) % 30];
            $group = $number % 5 === 4 ? $groups[$number % 3] : null;
            $reporter = $this->accounts[33 + $number % 7];
            $created = $this->at($days, 8 + $number % 12);

            $report = Report::query()->create([
                'reporter_id' => $reporter->getKey(),
                'target_type' => $group ? 'group' : 'user',
                'target_id' => $group ? $group->getKey() : $about->getKey(),
                'reported_user_id' => $group ? null : $about->getKey(),
                'reported_group_id' => $group?->getKey(),
                'reason_code' => $this->reason($number),
                'comment' => 'Invented report.',
                'priority' => 1 + $number % 3,
                'status' => $status,
                'assignee_id' => $status === 'new' ? null : $this->moderator($number)->getKey(),
                'due_at' => $created->copy()->addDays(2),
            ]);

            if ($handled) {
                $this->at(max(0, $days - 1), 20);
                $report->update([
                    'handled_by' => $this->moderator($number)->getKey(), 'handled_at' => now()->max($created),
                    'decision' => $status === 'resolved' ? 'Action taken.' : 'No breach of the rules found.',
                    'unfounded' => $status === 'rejected' && $number % 8 === 3,
                ]);
            }

            $reports[] = $report;
        }

        $this->present();

        return $reports;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function restrict(User|Group $subject, string $type, int $number, int $daysAgo, ?int $lasts = null, array $extra = []): Restriction
    {
        $starts = $this->at($daysAgo);
        $moderator = $this->moderator($number);

        return app(Restrictions::class)->restrict($moderator, $subject, [
            'type' => $type,
            'reason_code' => $this->reason($number),
            'comment' => 'Invented case.',
            'ends_at' => $lasts === null ? null : $starts->copy()->addDays($lasts),
            'actions' => $type === 'partial' ? ['messages', 'attachments'] : null,
            'starts_at' => $starts,
        ] + $extra, approved: true);
    }

    private function lift(User|Group $subject, Restriction $case, int $number, int $daysAgo): void
    {
        $this->at($daysAgo);
        app(Restrictions::class)->lift($this->moderator($number), $subject, (int) $case->getKey(), 'Lifted after a review.');
    }

    /**
     * @param  list<Group>  $groups
     * @param  list<Report>  $reports
     */
    private function cases(array $groups, array $reports): void
    {
        $number = 0;

        // In force now, one of every type.
        foreach (Restriction::TYPES as $type) {
            $this->restrict($this->subject(), $type, ++$number, 2 + $number * 2,
                in_array($type, Restriction::TIMED, true) ? 60 + $number * 5 : null);
        }

        // Still to start.
        foreach (['temporary', 'read_only', 'partial'] as $type) {
            $subject = $this->subject();
            $this->present();
            app(Restrictions::class)->restrict($this->moderator(++$number), $subject, [
                'type' => $type, 'reason_code' => $this->reason($number), 'comment' => 'Invented case.',
                'starts_at' => $this->now->copy()->addDays(20 + $number), 'ends_at' => $this->now->copy()->addDays(50 + $number),
                'actions' => $type === 'partial' ? ['reactions'] : null,
            ], approved: true);
        }

        // Over.
        foreach (['temporary', 'read_only', 'partial'] as $type) {
            $this->restrict($this->subject(), $type, ++$number, 60 + $number * 3, 7);
        }

        // Called off.
        foreach (['warning', 'temporary', 'permanent', 'read_only'] as $type) {
            $subject = $this->subject();
            $case = $this->restrict($subject, $type, ++$number, 90 + $number, in_array($type, Restriction::TIMED, true) ? 120 : null);
            $this->lift($subject, $case, $number, 40 + $number);
        }

        // Warnings over the months, some of them for a report. They replace nothing.
        $resolved = array_values(array_filter($reports, static fn (Report $report): bool => $report->status === 'resolved' && $report->reported_user_id !== null));

        foreach ($resolved as $index => $report) {
            $about = collect($this->accounts)->firstWhere('id', $report->reported_user_id);
            $days = (int) max(1, $report->handled_at?->diffInDays($this->now) ?? 1);
            $this->restrict($about, 'warning', ++$number, $days, extra: ['report_id' => $report->getKey()]);
        }

        $closed = $this->restrict($groups[2], 'closed', ++$number, 80, 30);
        $this->lift($groups[2], $closed, $number, 70);
        $this->restrict($groups[2], 'read_only', ++$number, 5, 45);
        $this->restrict($groups[1], 'read_only', ++$number, 120, 10);
        $this->present();
    }

    private function appeals(): void
    {
        $plan = [['new', 'temporary'], ['new', 'read_only'], ['new', 'partial'], ['upheld', 'temporary'], ['shortened', 'temporary'], ['replaced', 'temporary'], ['revoked', 'read_only']];

        foreach ($plan as $index => [$decision, $type]) {
            $days = 6 + $index * 9;
            $case = $this->restrict($this->subject(), $type, $index, $days, 240);
            $this->at($days - 2);
            $appeal = Appeal::query()->create(['restriction_id' => $case->getKey(), 'body' => 'Invented appeal: please look at this again.']);

            if ($decision !== 'new') {
                $this->at($days - 4);
                app(AppealDecisions::class)->decide($this->moderator($index), (int) $appeal->getKey(), $decision, 'Invented answer.',
                    in_array($decision, ['shortened', 'replaced'], true) ? now()->addDays(30) : null,
                    $decision === 'replaced' ? 'read_only' : $type);
            }
        }

        $this->present();
    }

    /** Deactivation only: it has no date to be purged on. */
    private function bin(): void
    {
        $removals = app(AccountRemoval::class);
        $options = ['transfer_to' => null, 'delete_messages' => false, 'delete_files' => false];

        foreach ([45, 20, 8] as $index => $days) {
            $this->at($days);
            $removal = $removals->start($this->moderator($index), $this->subject(), 'deactivate', 'account.owner_request', 'Invented.', $options, false);

            if ($index === 0) {
                $this->at($days - 10);
                $removals->restore($this->moderator($index), $removal);
            }
        }

        if (Removal::query()->whereNotNull('purge_at')->whereIn('subject_id', array_column($this->accounts, 'id'))->exists()) {
            throw new RuntimeException('Something would be purged.');
        }

        $this->present();
    }

    /**
     * Past ones were for everybody and are over; whatever can still be shown is
     * for a seeded group alone. Written as sent: nothing is delivered.
     *
     * @param  list<Group>  $groups
     */
    private function announcements(array $groups): void
    {
        $group = (string) $groups[0]->getKey();
        // [title, days ago it was sent (null: draft), starts in days, ends in days, audience]
        $plan = [
            ['New emoji set', 140, null, -130, 'all'],
            ['Planned maintenance', 75, null, -74, 'all'],
            ['Updated community rules', 35, null, -20, 'all'],
            ['Walk on Saturday', 2, null, 30, 'group'],
            ['Autumn meeting', 1, 25, 40, 'group'],
            ['Winter features', null, null, null, 'all'],
            ['Survey', null, null, null, 'all'],
        ];

        foreach ($plan as $index => [$title, $sent, $starts, $ends, $audience]) {
            $this->at($sent ?? 3);
            $announcement = Announcement::query()->create([
                'titles' => ['en' => $title], 'bodies' => ['en' => 'Invented announcement for the administration.'],
                'audience' => $audience, 'audience_value' => $audience === 'group' ? $group : null,
                'channels' => ['banner'], 'importance' => 1 + $index % 3, 'needs_confirmation' => $index % 2 === 0,
                'starts_at' => $starts === null ? null : $this->now->copy()->addDays($starts),
                'ends_at' => $ends === null ? null : $this->now->copy()->addDays($ends),
                'sent_at' => $sent === null ? null : now(), 'created_by' => $this->moderator($index)->getKey(),
            ]);

            if ($sent === null) {
                continue;
            }

            $readers = $announcement->audienceQuery()->whereKey(array_column($this->accounts, 'id'))->pluck('id');
            $announcement->update(['recipients' => $readers->count()]);

            if ($starts === null) {
                foreach ($readers->filter(static fn (int $id): bool => ($id + $index) % 3 !== 0) as $reader) {
                    DB::table('announcement_reads')->insert([
                        'announcement_id' => $announcement->getKey(), 'user_id' => $reader, 'channel' => 'banner',
                        'read_at' => now()->addHours(1 + $reader % 20)->min($this->now),
                    ]);
                }
            }
        }

        $this->present();
    }

    private function requests(): void
    {
        for ($number = 0; $number < 18; $number++) {
            $status = ['new', 'done', 'rejected'][$number % 3];
            $days = $status === 'new' ? 1 + $number : 20 + $number * 8;
            $created = $this->at($days);
            $request = AccountRequest::query()->create([
                'user_id' => $this->accounts[3 + ($number * 7) % 30]->getKey(), 'type' => $number % 2 === 0 ? 'export' : 'deletion',
                'status' => $status, 'due_at' => $created->copy()->addDays(AccountRequest::DAYS),
            ]);

            if ($status !== 'new') {
                $this->at($days - 3);
                $request->update(['handled_by' => $this->moderator($number)->getKey(), 'handled_at' => now()]);
            }
        }

        $this->present();
    }

    /** Waiting ones can be approved: they restrict a seeded account only. */
    private function approvals(): void
    {
        foreach ([null, null, null, true, true, false, false] as $number => $approved) {
            $subject = $this->subject();
            $days = $approved === null ? 1 + $number : 15 + $number * 12;
            $created = $this->at($days);
            $id = DB::table('admin_approvals')->insertGetId([
                'kind' => 'restrict', 'ability' => 'users.restrict', 'label' => $subject->name.': permanent',
                'payload' => Crypt::encryptString(json_encode(['type' => 'user', 'subject' => $subject->getKey(), 'notify' => false, 'bans' => [], 'banDays' => null,
                    'endSessions' => false, 'case' => ['type' => 'permanent', 'reason_code' => $this->reason($number), 'comment' => 'Invented case.']], JSON_THROW_ON_ERROR)),
                'requested_by' => $this->moderator($number)->getKey(), 'created_at' => $created,
            ]);

            if ($approved !== null) {
                $this->at($days - 1);
                $approver = $this->moderator($number + 1);
                DB::table('admin_approvals')->where('id', $id)->update(['decided_by' => $approver->getKey(), 'decided_at' => now(), 'approved' => $approved]);
                app(Journal::class)->record($approver, $approved ? 'approval_granted' : 'approval_refused', null, null, ['request' => $id, 'subject' => $subject->name]);
            }
        }

        $this->present();
    }

    private function signIns(): void
    {
        foreach ($this->accounts as $index => $account) {
            for ($number = 0; $number < 6; $number++) {
                $created = $this->at(($index * 5 + $number * 29) % 170, 6 + ($index + $number) % 16);

                if ($created < $account->created_at) {
                    continue;
                }

                SignIn::query()->create([
                    'user_id' => $account->getKey(), 'email' => $account->email, 'succeeded' => ($index + $number) % 7 !== 0,
                    'ip' => '192.0.2.'.(1 + ($index * 3 + $number) % 250), 'device' => ['Firefox on Linux', 'Safari on iPhone', 'Chrome on Windows'][($index + $number) % 3],
                ]);
            }
        }

        foreach ([2, 9, 31, 64] as $days) {
            $this->at($days, 3);
            SignIn::query()->create(['email' => 'unknown'.self::DOMAIN, 'succeeded' => false, 'ip' => '198.51.100.7', 'device' => 'Unknown']);
        }

        $this->present();
    }

    private function notes(): void
    {
        foreach ([3, 7, 12, 18, 25, 31] as $number => $index) {
            $this->at(10 + $number * 17);
            AdminNote::query()->create([
                'user_id' => $this->accounts[$index]->getKey(), 'notes' => 'Invented note: watch for repeats.',
                'tags' => ['review', 'spam', 'vip'][$number % 3],
            ]);
        }

        foreach (Template::KINDS as $number => $kind) {
            foreach (['Short answer', 'Detailed answer'] as $length => $title) {
                $this->at(90 - $number * 7 - $length);
                Template::query()->create([
                    'kind' => $kind, 'title' => "Seeded: {$title} ({$kind})",
                    'texts' => ['en' => 'Invented template text.', 'ru' => 'Выдуманный текст шаблона.'],
                ]);
            }
        }

        $this->present();
    }

    private function say(string $line): void
    {
        $this->command?->line($line);
    }
}
