<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'blocked_at')) {
            Schema::table('users', fn (Blueprint $table) => $table->timestamp('blocked_at')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'blocked_at')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('blocked_at'));
        }
    }
};
