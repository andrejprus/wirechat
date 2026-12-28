<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'has_cases')) {
            // Accounts that never had a case are not looked up in the restrictions.
            Schema::table('users', fn (Blueprint $table) => $table->boolean('has_cases')->default(false));
        }

        DB::table('users')->whereIn('id', DB::table('restrictions')->where('subject_type', 'user')->select('subject_id'))
            ->update(['has_cases' => true]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'has_cases')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('has_cases'));
        }
    }
};
