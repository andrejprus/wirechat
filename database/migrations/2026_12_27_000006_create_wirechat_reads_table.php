<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        // One row each time a member's read mark passes new messages: what was
        // written after after_at and up to read_at was read at read_at.
        Schema::create(Wirechat::formatTableName('reads'), function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->references('id')->on(Wirechat::participantModelTable())->cascadeOnDelete();
            $table->timestamp('after_at')->nullable();
            $table->timestamp('read_at');

            $table->index(['participant_id', 'read_at'], Wirechat::formatTableName('reads_participant_read'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Wirechat::formatTableName('reads'));
    }
};
