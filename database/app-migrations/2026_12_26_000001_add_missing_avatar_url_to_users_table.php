<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'avatar_url')) {
            Schema::table('users', fn (Blueprint $table) => $table->string('avatar_url')->nullable());
        }
    }

    public function down(): void
    {
        // Fresh installations already owned this column. Keep their data and any photos saved since the repair.
    }
};
