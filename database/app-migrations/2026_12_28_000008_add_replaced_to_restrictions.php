<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What a scheduled case cut short: case id => the end it had.
        Schema::table('restrictions', fn (Blueprint $table) => $table->json('replaced')->nullable());
    }

    public function down(): void
    {
        Schema::table('restrictions', fn (Blueprint $table) => $table->dropColumn('replaced'));
    }
};
