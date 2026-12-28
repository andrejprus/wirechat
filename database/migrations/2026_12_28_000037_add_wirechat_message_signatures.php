<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * Tamper evidence for messages and attachments. Only adds nullable columns, so
 * existing rows stay as they are until `wirechat:sign-messages` signs them.
 */
return new class extends Migration
{
    public function up(): void
    {
        $messages = Wirechat::messageModelTable();

        if (! Schema::hasColumn($messages, 'signature')) {
            Schema::table($messages, function (Blueprint $table): void {
                $table->string('uid', 36)->nullable()->unique();
                $table->string('signature', 64)->nullable();
                $table->string('signature_key', 16)->nullable();
                // What the row cannot say later: the reply target and the sender as signed.
                $table->text('signed_facts')->nullable();
            });
        }

        $attachments = Wirechat::attachmentModelTable();

        if (! Schema::hasColumn($attachments, 'signature')) {
            Schema::table($attachments, function (Blueprint $table): void {
                $table->string('content_hash', 64)->nullable();
                $table->string('signature', 64)->nullable();
                $table->string('signature_key', 16)->nullable();
            });
        }
    }

    public function down(): void
    {
        $messages = Wirechat::messageModelTable();

        if (Schema::hasColumn($messages, 'signature')) {
            Schema::table($messages, function (Blueprint $table): void {
                $table->dropUnique(['uid']);
                $table->dropColumn(['uid', 'signature', 'signature_key', 'signed_facts']);
            });
        }

        $attachments = Wirechat::attachmentModelTable();

        if (Schema::hasColumn($attachments, 'signature')) {
            Schema::table($attachments, function (Blueprint $table): void {
                $table->dropColumn(['content_hash', 'signature', 'signature_key']);
            });
        }
    }
};
