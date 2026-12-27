<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Wirechat::formatTableName('pins'), function (Blueprint $table) {
            $table->id();
            if (Wirechat::usesUuid()) {
                $table->uuid('conversation_id');
            } else {
                $table->unsignedBigInteger('conversation_id');
            }
            $table->foreign('conversation_id')->references('id')->on(Wirechat::conversationModelTable())->cascadeOnDelete();
            $table->foreignId('message_id')->references('id')->on(Wirechat::messageModelTable())->cascadeOnDelete();
            // Null: pinned for everyone in the chat. Otherwise only for this participant.
            $table->foreignId('participant_id')->nullable()->references('id')->on(Wirechat::participantModelTable())->cascadeOnDelete();
            $table->timestamps();

            $table->index(['conversation_id', 'participant_id'], Wirechat::formatTableName('pin_conversation_index'));
            $table->index('message_id', Wirechat::formatTableName('pin_message_index'));
            $table->index('participant_id', Wirechat::formatTableName('pin_participant_index'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Wirechat::formatTableName('pins'));
    }
};
