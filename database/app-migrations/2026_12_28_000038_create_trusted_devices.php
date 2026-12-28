<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The browsers and phones of an account, each with its own "remember me" credential.
        Schema::create('trusted_devices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->text('name')->nullable();
            $table->text('agent')->nullable();
            $table->text('ip')->nullable();
            $table->string('nonce', 40);
            $table->boolean('remember')->default(false);
            // Which users.remember_token the credential was issued under: whoever rotates it ends them all.
            $table->string('epoch', 64)->nullable();
            // Keeps requests that run side by side from noting one browser twice.
            $table->string('origin', 64)->unique();
            $table->timestamp('created_at');
            $table->timestamp('last_seen_at');
        });

        Schema::table('user_sessions', function (Blueprint $table): void {
            $table->unsignedBigInteger('device_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('user_sessions', function (Blueprint $table): void {
            $table->dropIndex(['device_id']);
            $table->dropColumn('device_id');
        });
        Schema::dropIfExists('trusted_devices');
    }
};
