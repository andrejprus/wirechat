<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Wirechat::formatTableName('chat_locks'), function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->unique(Wirechat::formatTableName('chat_lock_participant'))
                ->references('id')->on(Wirechat::participantModelTable())->cascadeOnDelete();
            $table->string('pin_hash');
            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('failed_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Wirechat::formatTableName('chat_locks'));
    }
};
