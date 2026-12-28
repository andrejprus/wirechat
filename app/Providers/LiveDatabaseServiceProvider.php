<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

/**
 * The application's database holds the real data: migrations run on it and
 * nowhere else, and no command may empty or rewind it.
 */
class LiveDatabaseServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // The fresh, refresh, reset and rollback migration commands, and the wipe command.
        DB::prohibitDestructiveCommands();

        Event::listen(MigrationsStarted::class, static function (): void {
            if (realpath(DB::connection()->getDatabaseName()) !== realpath(database_path('database.sqlite'))) {
                throw new RuntimeException('Migrations run only on database/database.sqlite.');
            }
        });
    }
}
