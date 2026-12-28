<?php

use App\Models\User;
use App\Moderation\Appeal;
use App\Moderation\JournalEntry;
use App\Moderation\Removal;
use App\Moderation\Report;
use App\Services\Admin\AccountRemoval;
use App\Services\Admin\Alerts;
use App\Services\Admin\GroupRemoval;
use App\Services\Admin\Settings;
use Database\Seeders\Demo\Commands;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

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

if (class_exists(Commands::class)) {
    Commands::register();
}
