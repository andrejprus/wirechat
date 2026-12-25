<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create(Wirechat::messageReactionModelTable(), function (Blueprint $table) {
            $table->id();

            $table->foreignId('message_id')->references('id')->on(Wirechat::messageModelTable())->cascadeOnDelete();
            $table->foreignId('participant_id')->references('id')->on(Wirechat::participantModelTable())->cascadeOnDelete();

            $table->string('emoji', 32);
            $table->timestamps();

            // One reaction per participant per message.
            $table->unique(['message_id', 'participant_id'], Wirechat::formatTableName('reaction_msg_part_unique'));
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(Wirechat::messageReactionModelTable());
    }
};
