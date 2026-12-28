<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array TABLES = ['users', 'admins'];

    /** bcrypt in any of its prefixes, or argon: what sign-in can already check. */
    private const string HASH = '/^\$(2[abxy]\$\d{2}\$.{53}$|argon2(i|id|d)\$)/';

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            DB::table($table)->select(['id', 'password'])->chunkById(200, static function ($accounts) use ($table): void {
                foreach ($accounts as $account) {
                    $stored = (string) $account->password;

                    if ($stored === '' || preg_match(self::HASH, $stored) === 1) {
                        continue;
                    }

                    // The replaced text must not stay behind in free pages of the file.
                    DB::statement('PRAGMA secure_delete = ON');
                    DB::table($table)->where('id', $account->id)->where('password', $stored)
                        ->update(['password' => Hash::make($stored)]);
                }
            });
        }
    }

    /** A hash cannot be turned back. */
    public function down(): void {}
};
