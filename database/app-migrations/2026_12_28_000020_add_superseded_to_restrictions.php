<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Closed by a newer case rather than called off: it still counts as a violation.
        Schema::table('restrictions', function (Blueprint $table): void {
            $table->boolean('superseded')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('restrictions', function (Blueprint $table): void {
            $table->dropColumn('superseded');
        });
    }
};
