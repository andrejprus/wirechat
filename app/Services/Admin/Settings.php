<?php

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What administrators changed. A key that is not stored keeps the value of the
 * configuration, so an installation behaves as before until something is saved.
 * Registered as a scoped instance: read once per request or job.
 */
class Settings
{
    /** @var array<string, mixed>|null */
    private ?array $stored = null;

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        if ($this->stored === null) {
            // Missing table or database: the configuration applies.
            $this->stored = rescue(static fn (): array => Schema::hasTable('app_settings')
                ? DB::table('app_settings')->pluck('value', 'key')->map(static fn (string $value): mixed => json_decode($value, true))->all()
                : [], [], false);
        }

        return $this->stored;
    }

    public function set(User $administrator, string $key, mixed $value): void
    {
        DB::table('app_settings')->updateOrInsert(['key' => $key], [
            'value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'updated_by' => $administrator->getKey(),
            'updated_at' => now(),
        ]);
        $this->stored = null;
    }

    public function forget(string $key): void
    {
        DB::table('app_settings')->where('key', $key)->delete();
        $this->stored = null;
    }
}
