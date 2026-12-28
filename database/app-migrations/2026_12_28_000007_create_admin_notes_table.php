<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Seen by administrators only; kept apart from the account.
        Schema::create('admin_notes', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
            $table->text('notes')->nullable();
            $table->string('tags', 300)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notes');
    }
};
