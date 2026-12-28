<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Wirechat::formatTableName('reply_marks'), function (Blueprint $table) {
            $table->id();
            if (Wirechat::usesUuid()) {
                $table->uuid('conversation_id');
            } else {
                $table->unsignedBigInteger('conversation_id');
            }
            $table->foreign('conversation_id')->references('id')->on(Wirechat::conversationModelTable())->cascadeOnDelete();
            $table->foreignId('message_id')->references('id')->on(Wirechat::messageModelTable())->cascadeOnDelete();
            // The author of the message, who asks for the answer.
            $table->foreignId('participant_id')->references('id')->on(Wirechat::participantModelTable())->cascadeOnDelete();
            $table->timestamps();

            $table->unique('message_id', Wirechat::formatTableName('reply_mark_message_unique'));
            $table->index('conversation_id', Wirechat::formatTableName('reply_mark_conversation_index'));
            $table->index('participant_id', Wirechat::formatTableName('reply_mark_participant_index'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Wirechat::formatTableName('reply_marks'));
    }
};
