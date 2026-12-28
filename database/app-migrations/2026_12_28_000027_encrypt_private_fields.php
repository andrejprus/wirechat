<?php

declare(strict_types=1);

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // VACUUM cannot run inside a transaction; the rows have one of their own.
    public $withinTransaction = false;

    /** Private values that no query searches, sorts or compares: table => [key, columns]. */
    private const array FIELDS = [
        'user_profiles' => ['id', ['bio', 'occupation', 'city', 'interests']],
        'admin_notes' => ['user_id', ['notes', 'tags']],
        'group_settings' => ['group_id', ['notes', 'tags']],
        'restrictions' => ['id', ['custom_reason', 'comment', 'note', 'lift_reason', 'evidence_name']],
        'appeals' => ['id', ['answer', 'file_name']],
        'reports' => ['id', ['comment', 'excerpt', 'note', 'decision', 'answer_reporter', 'answer_reported']],
        'removals' => ['id', ['comment']],
        'admin_approvals' => ['id', ['payload']],
        'user_sessions' => ['id', ['ip', 'device']],
        'sign_ins' => ['id', ['device']],
    ];

    public function up(): void
    {
        $this->rewrite(fn (string $value): ?string => $this->plain($value) === null ? Crypt::encryptString($value) : null);
        $this->compact();
    }

    public function down(): void
    {
        $this->rewrite($this->plain(...));
        $this->compact();
    }

    /** @param Closure(string): ?string $change null leaves the value as it is */
    private function rewrite(Closure $change): void
    {
        DB::transaction(function () use ($change): void {
            foreach (self::FIELDS as $table => [$key, $columns]) {
                if (! Schema::hasTable($table)) {
                    continue;
                }

                DB::table($table)->select([$key, ...$columns])->chunkById(200, function ($rows) use ($table, $key, $columns, $change): void {
                    foreach ($rows as $row) {
                        $values = [];

                        foreach ($columns as $column) {
                            $value = $row->{$column} === null ? null : $change((string) $row->{$column});

                            if ($value !== null) {
                                $values[$column] = $value;
                            }
                        }

                        if ($values !== []) {
                            DB::table($table)->where($key, $row->{$key})->update($values);
                        }
                    }
                }, $key);
            }
        });
    }

    /** The plain value of an encrypted one; null when the value is not encrypted. */
    private function plain(string $value): ?string
    {
        $payload = json_decode((string) base64_decode($value, true), true);

        if (! is_array($payload) || ! isset($payload['iv'], $payload['value'], $payload['mac'])) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException $e) {
            // Encrypted with another key: encrypting it again would bury it.
            throw new RuntimeException('A value is encrypted with a different APP_KEY.', previous: $e);
        }
    }

    /** The old values would stay readable in free pages and in the write-ahead log. */
    private function compact(): void
    {
        if (DB::transactionLevel() > 0 || DB::connection()->getDatabaseName() === ':memory:') {
            return;
        }

        DB::statement('VACUUM');
        DB::statement('PRAGMA wal_checkpoint(TRUNCATE)');
    }
};
