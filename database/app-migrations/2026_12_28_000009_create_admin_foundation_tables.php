<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_journal', function (Blueprint $table): void {
            $table->string('role', 60)->nullable();
            $table->string('result', 20)->default('success');
        });

        // Only what an administrator changed: everything else follows the configuration.
        Schema::create('app_settings', function (Blueprint $table): void {
            $table->string('key', 100)->primary();
            $table->text('value');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        // The bin. A row exists only because an administrator put something there.
        Schema::create('removals', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 10);
            $table->unsignedBigInteger('subject_id');
            $table->string('label', 500);
            $table->string('variant', 20);
            $table->string('reason_code', 80);
            $table->text('comment')->nullable();
            $table->json('options')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamp('purge_at')->nullable();
            $table->timestamp('restored_at')->nullable();
            $table->unsignedBigInteger('restored_by')->nullable();
            $table->timestamp('purged_at')->nullable();
            $table->unsignedBigInteger('purged_by')->nullable();
            $table->timestamps();
            $table->index(['kind', 'subject_id']);
        });

        Schema::create('account_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('type', 10);
            $table->string('status', 10)->default('new');
            $table->timestamp('due_at');
            $table->unsignedBigInteger('handled_by')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_requests');
        Schema::dropIfExists('removals');
        Schema::dropIfExists('app_settings');
        Schema::table('admin_journal', function (Blueprint $table): void {
            $table->dropColumn(['role', 'result']);
        });
    }
};
