<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Only for groups an administrator set something on: the others follow the panel.
        Schema::create('group_settings', function (Blueprint $table): void {
            $table->unsignedBigInteger('group_id')->primary();
            $table->unsignedBigInteger('conversation_id')->unique();
            $table->unsignedInteger('member_limit')->nullable();
            $table->unsignedInteger('slow_mode')->default(0);
            $table->boolean('allow_links')->default(true);
            $table->boolean('allow_files')->default(true);
            $table->boolean('allow_voice')->default(true);
            $table->boolean('archived')->default(false);
            $table->boolean('hidden')->default(false);
            $table->boolean('verified')->default(false);
            $table->string('announcement', 500)->nullable();
            $table->string('tags', 300)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('group_member_limits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conversation_id')->index();
            $table->unsignedBigInteger('user_id');
            $table->timestamp('ends_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['conversation_id', 'user_id']);
        });

        // Who brought a member in, remembered from now on.
        Schema::create('group_member_adds', function (Blueprint $table): void {
            $table->unsignedBigInteger('participant_id')->primary();
            $table->unsignedBigInteger('added_by');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_member_adds');
        Schema::dropIfExists('group_member_limits');
        Schema::dropIfExists('group_settings');
    }
};
