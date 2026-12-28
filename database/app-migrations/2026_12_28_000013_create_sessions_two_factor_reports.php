<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The sessions live in the session store: this is the application's own list of them.
        Schema::create('user_sessions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('token', 64)->unique();
            $table->text('session_id');
            $table->string('ip', 45)->nullable();
            $table->string('device', 255)->nullable();
            $table->timestamp('created_at');
            $table->timestamp('last_seen_at');
        });

        // Only for accounts that turned the second step on.
        Schema::create('two_factor', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
            $table->text('secret');
            $table->text('recovery_codes');
            $table->timestamp('confirmed_at')->nullable();
            $table->unsignedBigInteger('last_step')->default(0);
        });

        Schema::create('reports', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reporter_id')->index();
            $table->string('target_type', 10);
            $table->unsignedBigInteger('target_id');
            // Who and where it is about, so it can be found after the target is gone.
            $table->unsignedBigInteger('reported_user_id')->nullable()->index();
            $table->unsignedBigInteger('reported_group_id')->nullable()->index();
            $table->string('reason_code', 80);
            $table->text('comment')->nullable();
            // Copied from what the reporter attached: the only message text an administrator sees.
            $table->text('excerpt')->nullable();
            $table->string('screenshot_path')->nullable();
            $table->unsignedTinyInteger('priority')->default(2);
            $table->string('status', 10)->default('new')->index();
            $table->unsignedBigInteger('assignee_id')->nullable()->index();
            $table->timestamp('due_at')->nullable();
            $table->text('note')->nullable();
            $table->text('decision')->nullable();
            $table->text('answer_reporter')->nullable();
            $table->text('answer_reported')->nullable();
            $table->boolean('unfounded')->default(false);
            $table->unsignedBigInteger('handled_by')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
        Schema::dropIfExists('two_factor');
        Schema::dropIfExists('user_sessions');
    }
};
