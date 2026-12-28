<?php

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What administrators changed. A key that is not stored keeps the value of the
 * configuration, so an installation behaves as before until something is saved.
 * Registered as a scoped instance: read once per request or job.
 */
class Settings
{
    private const string CACHE = 'app-settings';

    /** @var array<string, mixed>|null */
    private ?array $stored = null;

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        // Kept in the cache, so that reading a setting costs a page no query.
        $this->stored ??= rescue(static function (): array {
            $stored = Cache::get(self::CACHE);

            if (is_array($stored)) {
                return $stored;
            }

            // Missing table or database: the configuration applies, and nothing is remembered.
            if (! Schema::hasTable('app_settings')) {
                return [];
            }

            $stored = DB::table('app_settings')->pluck('value', 'key')->map(static fn (string $value): mixed => json_decode($value, true))->all();
            Cache::forever(self::CACHE, $stored);

            return $stored;
        }, [], false);

        return $this->stored;
    }

    public function set(User $administrator, string $key, mixed $value): void
    {
        DB::table('app_settings')->updateOrInsert(['key' => $key], [
            'value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'updated_by' => $administrator->getKey(),
            'updated_at' => now(),
        ]);
        $this->changed();
    }

    public function forget(string $key): void
    {
        DB::table('app_settings')->where('key', $key)->delete();
        $this->changed();
    }

    private function changed(): void
    {
        $this->stored = null;
        Cache::forget(self::CACHE);
        // And again once stored: another request may have read the old values meanwhile.
        DB::afterCommit(static fn () => Cache::forget(self::CACHE));
    }
}
