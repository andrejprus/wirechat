<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The language last used, apart from the one chosen in the profile.
        if (! Schema::hasColumn('users', 'last_locale')) {
            Schema::table('users', fn (Blueprint $table) => $table->string('last_locale', 8)->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'last_locale')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('last_locale'));
        }
    }
};
