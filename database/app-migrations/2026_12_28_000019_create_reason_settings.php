<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Changes to the built-in reasons, and the reasons an administrator added.
        Schema::create('reason_settings', function (Blueprint $table): void {
            $table->string('code', 80)->primary();
            $table->json('names')->nullable();
            $table->json('texts')->nullable();
            $table->string('keywords', 500)->nullable();
            $table->unsignedTinyInteger('severity')->nullable();
            $table->string('type', 20)->nullable();
            $table->unsignedSmallInteger('days')->nullable();
            $table->boolean('comment_required')->default(false);
            $table->boolean('appealable')->default(true);
            $table->boolean('enabled')->default(true);
            $table->smallInteger('position')->default(0);
            $table->boolean('custom')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reason_settings');
    }
};
