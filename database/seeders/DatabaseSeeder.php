<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Accounts for local development, never created anywhere else. They get
     * WIRECHAT_DEMO_PASSWORD; without it each gets a random password, and the
     * reset link sets a known one.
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
            'sam@example.test' => 'Sam Stranger',
        ];

        foreach ($accounts as $email => $name) {
            User::query()->firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => config('demo.password') ?: Str::password(32), 'email_verified_at' => now()],
            );
        }

        $this->call(ChatHistorySeeder::class);

        if (config('demo.with_database_seeder') === true) {
            $this->call(WirechatDemoSeeder::class);
        }
    }
}
