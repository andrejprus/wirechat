<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What a case of type "email" took away, to give back when it is lifted.
        Schema::table('restrictions', fn (Blueprint $table) => $table->timestamp('previous_verified_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('restrictions', fn (Blueprint $table) => $table->dropColumn('previous_verified_at'));
    }
};
