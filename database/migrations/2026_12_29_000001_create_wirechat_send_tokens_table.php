<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Wirechat::formatTableName('send_tokens'), function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->references('id')->on(Wirechat::participantModelTable())->cascadeOnDelete();
            // Made by the sender's browser, so that a repeat of a send is known as one.
            $table->string('token', 64);
            // What a send of the composer held, as keyed hashes.
            $table->string('text_hash', 64)->nullable();
            $table->text('upload_hashes')->nullable();
            $table->unsignedBigInteger('reply_id')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['participant_id', 'token'], Wirechat::formatTableName('send_token_unique'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Wirechat::formatTableName('send_tokens'));
    }
};
