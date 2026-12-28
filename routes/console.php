<?php

use App\Moderation\Removal;
use App\Services\Admin\AccountRemoval;
use App\Services\Admin\GroupRemoval;
use Database\Seeders\Demo\Commands;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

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

if (class_exists(Commands::class)) {
    Commands::register();
}
