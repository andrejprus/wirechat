<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\Account\Nicknames;
use Illuminate\Database\Migrations\Migration;

/** Data only, safe to run again: chosen nicknames are never touched. */
return new class extends Migration
{
    public function up(): void
    {
        User::query()->whereDoesntHave('profile', fn ($profile) => $profile->whereNotNull('username'))
            ->lazyById()
            ->each(Nicknames::assign(...));
    }

    public function down(): void
    {
        // Nicknames stay: people may already be mentioned by them.
    }
};
