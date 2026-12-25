<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Accounts for local development. Their password is public, so they are
     * never created anywhere else.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('No accounts seeded: the environment is not local or testing.');

            return;
        }

        $accounts = [
            'alice@example.test' => 'Alice Adams',
            'bob@example.test' => 'Bob Brown',
            'carol@example.test' => 'Carol Clark',
            'dave@example.test' => 'Dave Davis',
            // Stays out of the others' chats, to check that they are private.
            'sam@example.test' => 'Sam Stranger',
        ];

        foreach ($accounts as $email => $name) {
            User::query()->firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => 'password'],
            )->forceFill(['email_verified_at' => now()])->save();
        }
    }
}
