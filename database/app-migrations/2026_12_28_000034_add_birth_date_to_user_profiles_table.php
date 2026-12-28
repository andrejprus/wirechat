<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Encrypted text (Y-m-d), so the database cannot filter or sort by it.
        Schema::table('user_profiles', function (Blueprint $table): void {
            $table->text('birth_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('user_profiles', function (Blueprint $table): void {
            $table->dropColumn('birth_date');
        });
    }
};
