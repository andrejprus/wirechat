<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * Whom each chat key version was made for. Wrapped keys are deleted with a revoked
 * browser, so they cannot say that the version is still shared with it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Wirechat::formatTableName('secret_epochs'), function (Blueprint $table): void {
            $table->id();
            Wirechat::usesUuid() ? $table->uuid('conversation_id') : $table->unsignedBigInteger('conversation_id');
            $table->foreign('conversation_id')->references('id')->on(Wirechat::conversationModelTable())->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->text('recipients');
            $table->string('signer', 150);
            $table->string('signer_device', 36);
            // A group key only: the members it was made for, a commitment to the key and the signature over both.
            $table->text('members')->nullable();
            $table->string('commitment', 50)->nullable();
            $table->string('signature', 100)->nullable();
            $table->timestamp('created_at');
            $table->unique(['conversation_id', 'version'], Wirechat::formatTableName('secret_epoch_unique'));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Wirechat::formatTableName('secret_epochs'));
    }
};
