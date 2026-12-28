<?php

use App\Android\ServerIdentity;
use App\Auth\SignInLocks;
use App\Auth\TrustedDevices;
use App\Models\User;
use App\Moderation\Appeal;
use App\Moderation\JournalEntry;
use App\Moderation\Removal;
use App\Moderation\Report;
use App\Services\Admin\AccountRemoval;
use App\Services\Admin\Alerts;
use App\Services\Admin\GroupRemoval;
use App\Services\Admin\RecordWorkerSeen;
use App\Services\Admin\Settings;
use App\Services\Admin\SystemReport;
use App\Support\GeoIpImport;
use Database\Seeders\AdminDataSeeder;
use Database\Seeders\Demo\Commands;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Wirechat\Wirechat\Support\MediaOptimizer;
use Wirechat\Wirechat\Support\VideoMetadata;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('android:identity-key', function (ServerIdentity $identity): void {
    $this->info(($identity->create() ? 'Created ' : 'Kept the existing key in ').$identity->path());
})->purpose('Create the key with which the Android app recognises this server');

// Carries out what an administrator put in the bin, once its days are over. Nothing else.
Artisan::command('admin:purge-bin', function (AccountRemoval $accounts, GroupRemoval $groups): void {
    if (! Removal::available()) {
        return;
    }

    Removal::query()->scopes(['open'])->whereNotNull('purge_at')->where('purge_at', '<=', now())->get()
        ->each(static fn (Removal $removal) => $removal->kind === 'group' ? $groups->purge($removal) : $accounts->purge($removal));
})->purpose('Purge what has been in the bin long enough');

Schedule::command('admin:purge-bin')->hourly()->withoutOverlapping();

// Only when a number of days is saved in the settings; otherwise the journal is kept for ever.
Artisan::command('admin:trim-journal', function (Settings $settings): void {
    $days = (int) $settings->get('journal.retention_days', 0);

    if ($days > 0 && Schema::hasTable('admin_journal')) {
        // The model refuses changes; retention is the one way an entry goes.
        DB::table((new JournalEntry)->getTable())->where('created_at', '<', now()->subDays($days))->delete();
    }
})->purpose('Delete journal entries past the saved retention');

Schedule::command('admin:trim-journal')->daily()->withoutOverlapping();

Artisan::command('admin:digest', function (Settings $settings, Alerts $alerts): void {
    if (! $settings->get('admins.daily_digest', false) || ! Report::available()) {
        return;
    }

    $alerts->send('statistics.view', 'account::alerts.digest_subject', [
        ['account::alerts.digest_reports', ['count' => Report::query()->scopes(['waiting'])->count()]],
        ['account::alerts.digest_appeals', ['count' => Appeal::query()->where('status', 'new')->count()]],
        ['account::alerts.digest_accounts', ['count' => User::query()->where('created_at', '>', now()->subDay())->count()]],
        ['account::alerts.digest_jobs', ['count' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0]],
    ]);
})->purpose('Mail the administrators the daily summary, when switched on');

Schedule::command('admin:digest')->dailyAt('07:00')->withoutOverlapping();

// The administration shows when the scheduler last ran.
Schedule::call(static function (): void {
    Cache::forever('scheduler-seen', now()->timestamp);
    // Only a running worker carries this out: never "failover", which would run it here when Redis is down.
    $connection = config('queue.default') === 'failover' ? config('queue.connections.failover.connections.0') : config('queue.default');

    // One probe waits at a time, so nothing piles up without a worker.
    if ($connection !== 'sync' && Cache::add('worker-probe', 1, 3600)) {
        // A block body, so the job is pushed inside rescue() and not after it, when the PendingDispatch is destroyed.
        rescue(static function () use ($connection): void {
            RecordWorkerSeen::dispatch()->onConnection($connection);
        }, static fn () => Cache::forget('worker-probe'), false);
    }
})->everyMinute()->name('admin:heartbeat');

// Warnings about space and the queue, at most once a day.
Artisan::command('admin:watch', function (Settings $settings, SystemReport $report, Alerts $alerts): void {
    $lines = [];

    if (($percent = $report->usedPercent()) >= (int) $settings->get('storage.warn_disk_percent', 90)) {
        $lines[] = ['account::system.warning_disk', ['percent' => $percent]];
    }

    if (($waiting = (int) $report->waitingJobs()) >= (int) $settings->get('storage.warn_queue', 1000)) {
        $lines[] = ['account::system.warning_queue', ['count' => $waiting]];
    }

    // Only to the address saved for it: without one nothing is sent.
    $address = (string) $settings->get('storage.warn_email', '');

    if ($lines !== [] && $address !== '' && Cache::add('admin-warned', true, now()->addDay())) {
        $alerts->sendTo($address, 'account::system.warning_subject', $lines);
    }
})->purpose('Mail a warning when space or the queue passes its limit');

Schedule::command('admin:watch')->hourly()->withoutOverlapping();

// What has expired and is of no use to anybody. Messages and their history stay.
Artisan::command('app:prune-stale', function (): void {
    // Uploads that were never sent. Livewire removes them only when somebody uploads again.
    $disk = FileUploadConfiguration::storage();
    $disk->delete(array_values(array_filter(
        $disk->allFiles(FileUploadConfiguration::path()),
        static fn (string $file): bool => $disk->lastModified($file) < now()->subDay()->getTimestamp(),
    )));

    // Rows of sessions that have ended. A remembered device keeps its own: it may still hold a socket.
    if (Schema::hasTable('user_sessions')) {
        DB::table('user_sessions')->where('last_seen_at', '<', now()->subMinutes((int) config('session.lifetime') + 10))
            ->when(Schema::hasTable('trusted_devices') && Schema::hasColumn('user_sessions', 'device_id'), static fn ($query) => $query
                ->whereNotExists(static fn ($devices) => $devices->from('trusted_devices')
                    ->whereColumn('trusted_devices.id', 'user_sessions.device_id')->where('remember', true)))
            ->delete();
    }

    // Both cookies of a device have run out by now, so it cannot come back as the same one.
    if (Schema::hasTable('trusted_devices')) {
        DB::table('trusted_devices')->where('last_seen_at', '<', now()->subMinutes((int) config('auth.guards.web.remember', 576000)))->delete();
    }

    // Long answered or no longer shown. A rejected sign-in waits for the new password.
    if (Schema::hasTable('sign_in_alerts')) {
        DB::table('sign_in_alerts')->where('created_at', '<', now()->subDays(90))
            ->where(static fn ($query) => $query->whereNotNull('closed_at')->orWhereNull('answer')->orWhere('answer', '!=', 'not_me'))
            ->delete();
    }

    // Counters without a recent failure start again anyway.
    if (Schema::hasTable('sign_in_locks')) {
        DB::table('sign_in_locks')->where('last_failed_at', '<', now()->subHours(SignInLocks::FORGET_HOURS))->delete();
    }
})->purpose('Delete expired sessions, devices, alerts and abandoned uploads');

Schedule::command('app:prune-stale')->daily()->withoutOverlapping();

Artisan::command('devices:expire', function (TrustedDevices $devices): void {
    if ($devices->available()) {
        $this->info($devices->revokeExpired().' device(s) signed out.');
    }
})->purpose('Sign out devices idle or signed in for too long');

Schedule::command('devices:expire')->hourly()->withoutOverlapping();

Artisan::command('geoip:update', function (GeoIpImport $import): void {
    $started = microtime(true);
    $done = $import->run();
    $this->info(sprintf('Release %s: %d rows read, %d ranges, %d places, %.0f s.', $done['release'], $done['read'], $done['ranges'], $done['places'], microtime(true) - $started));
})->purpose('Load the monthly database that turns an address into an approximate place');

Schedule::command('geoip:update')->monthlyOn(3, '04:30')->withoutOverlapping();
Schedule::command('wirechat:delete-expired')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('wirechat:auto-archive')->hourly()->withoutOverlapping();
Schedule::command('auth:clear-resets')->daily();
Schedule::command('queue:prune-failed', ['--hours' => 720])->daily();

// Takes away what `db:seed --class=AdminDataSeeder` added, and only that.
if (class_exists(AdminDataSeeder::class)) {
    Artisan::command('admin:remove-seeded-data', function (): void {
        $deleted = AdminDataSeeder::remove();

        foreach ($deleted as $table => $rows) {
            $this->line(str_pad($table, 32).$rows);
        }

        $this->info($deleted === [] ? 'Nothing seeded to remove.' : 'Removed.');
    })->purpose('Remove the invented administration records');
}

if (class_exists(Commands::class)) {
    Commands::register();
}

// Profile photos and moderation files kept before metadata was removed; `wirechat:clean-photos` does the chat's.
Artisan::command('app:clean-photos {--force : Rewrite the files and delete the originals}', function (): int {
    $disk = Storage::disk('local');
    $force = (bool) $this->option('force');
    $counts = ['to rewrite' => 0, 'rewritten' => 0, 'clean' => 0, 'cannot be cleaned' => 0, 'missing' => 0];
    $columns = [['users', 'avatar_url'], ['reports', 'screenshot_path'], ['appeals', 'file_path'], ['restrictions', 'evidence_path']];
    $workspace = VideoMetadata::workspace();
    File::ensureDirectoryExists($workspace);

    try {
        foreach ($columns as [$table, $column]) {
            foreach (DB::table($table)->whereNotNull($column)->orderBy('id')->get(['id', $column]) as $row) {
                $old = (string) $row->{$column};

                if (! preg_match('~\A(profile-photos|moderation)/.+\.\w+\z~', $old)) {
                    continue;
                }

                $bytes = $disk->get($old);

                if ($bytes === null) {
                    $counts['missing']++;

                    continue;
                }

                File::put($workspace.'/source', $bytes);
                $done = MediaOptimizer::withoutMetadata($workspace.'/source', $workspace.'/clean');
                $outcome = match (true) {
                    $done === null => 'clean',
                    $done === false => 'cannot be cleaned',
                    ! $force => 'to rewrite',
                    default => 'rewritten',
                };
                $counts[$outcome]++;

                if ($outcome !== 'rewritten') {
                    continue;
                }

                $clean = File::get($workspace.'/clean');
                $name = $table === 'users' ? sha1($clean) : Str::random(40);
                $path = dirname($old).'/'.$name.'.'.pathinfo($old, PATHINFO_EXTENSION);

                if (! $disk->put($path, $clean) || DB::table($table)->where('id', $row->id)->where($column, $old)->update([$column => $path]) !== 1) {
                    throw new RuntimeException("Unable to replace {$old}.");
                }

                $disk->delete($old);
            }
        }
    } finally {
        File::deleteDirectory($workspace);
    }

    $this->table(['Files', 'Count'], array_map(null, array_keys($counts), array_values($counts)));

    return $counts['cannot be cleaned'] === 0 ? 0 : 1;
})->purpose('Remove metadata from stored profile photos and moderation files (dry run unless --force)');
