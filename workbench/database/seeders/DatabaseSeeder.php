<?php

namespace Workbench\Database\Seeders;

use Illuminate\Database\Seeder;
use Workbench\App\Models\User;

class DatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'demo@example.test'],
            [
                'name' => 'Demo User',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'friend@example.test'],
            [
                'name' => 'Demo Friend',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'guest@example.test'],
            [
                'name' => 'Demo Guest',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'visitor@example.test'],
            [
                'name' => 'Demo Visitor',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        // A third account, to check that others cannot read a private chat.
        User::query()->updateOrCreate(
            ['email' => 'stranger@example.test'],
            [
                'name' => 'Sam Stranger',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );
    }
}
