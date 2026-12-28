<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Wirechat::formatTableName('important_messages'), function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->references('id')->on(Wirechat::messageModelTable())->cascadeOnDelete();
            $table->foreignId('participant_id')->references('id')->on(Wirechat::participantModelTable())->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['participant_id', 'message_id'], Wirechat::formatTableName('important_participant_message'));
            $table->index('message_id', Wirechat::formatTableName('important_message_index'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Wirechat::formatTableName('important_messages'));
    }
};
