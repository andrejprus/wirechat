<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * End-to-end encrypted direct chats. The server keeps public keys, wrapped chat keys
 * and ciphertext only. Triggers refuse plain text written past the models.
 */
return new class extends Migration
{
    public function up(): void
    {
        $conversations = Wirechat::conversationModelTable();
        $messages = Wirechat::messageModelTable();
        $conversation = static function (Blueprint $table) use ($conversations): void {
            Wirechat::usesUuid() ? $table->uuid('conversation_id') : $table->unsignedBigInteger('conversation_id');
            $table->foreign('conversation_id')->references('id')->on($conversations)->cascadeOnDelete();
        };

        Schema::create(Wirechat::formatTableName('secret_chats'), function (Blueprint $table) use ($conversation): void {
            $table->id();
            $conversation($table);
            // Both people, in a fixed order: one secret chat for a pair.
            $table->string('pair', 191)->unique();
            $table->timestamps();
            $table->unique('conversation_id');
        });

        Schema::create(Wirechat::formatTableName('secret_identities'), function (Blueprint $table): void {
            $table->id();
            $table->string('owner', 150)->unique();
            $table->string('sign_public', 100);
            $table->string('recovery_public', 100);
            $table->string('recovery_signature', 100);
            // The private keys, encrypted in the browser with the recovery code.
            $table->text('backup');
            $table->string('backup_salt', 30);
            $table->string('backup_iv', 20);
            $table->timestamps();
        });

        Schema::create(Wirechat::formatTableName('secret_devices'), function (Blueprint $table): void {
            $table->id();
            $table->string('owner', 150)->index();
            $table->string('uuid', 36)->unique();
            $table->string('ecdh_public', 100);
            $table->string('sign_public', 100);
            $table->string('certificate', 100);
            $table->unsignedBigInteger('trusted_device_id')->nullable();
            // A revoked device keeps its public keys, so that what it signed can still be checked.
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create(Wirechat::formatTableName('secret_keys'), function (Blueprint $table) use ($conversation): void {
            $table->id();
            $conversation($table);
            $table->unsignedInteger('version');
            $table->string('recipient', 160)->index();
            $table->string('signer', 150);
            $table->string('signer_device', 36);
            $table->string('ephemeral', 100);
            $table->string('iv', 20);
            $table->string('wrapped', 80);
            $table->string('signature', 100);
            $table->timestamp('created_at');
            $table->unique(['conversation_id', 'version', 'recipient'], Wirechat::formatTableName('secret_key_unique'));
        });

        Schema::create(Wirechat::formatTableName('secret_messages'), function (Blueprint $table) use ($conversation, $messages): void {
            $table->id();
            $conversation($table);
            $table->string('uuid', 36);
            $table->foreignId('message_id')->references('id')->on($messages)->cascadeOnDelete();
            $table->unique(['conversation_id', 'uuid'], Wirechat::formatTableName('secret_message_uuid'));
            $table->unique('message_id', Wirechat::formatTableName('secret_message_unique'));
        });

        $this->guard();
    }

    public function down(): void
    {
        foreach (['insert', 'update', 'file_insert', 'file_update'] as $name) {
            DB::statement('DROP TRIGGER IF EXISTS '.Wirechat::formatTableName('secret_'.$name.'_guard'));
        }

        foreach (['secret_messages', 'secret_keys', 'secret_devices', 'secret_identities', 'secret_chats'] as $table) {
            Schema::dropIfExists(Wirechat::formatTableName($table));
        }
    }

    /** A body is an envelope, or that envelope encrypted at rest. Nothing else is stored. */
    private function guard(): void
    {
        $messages = Wirechat::messageModelTable();
        $files = Wirechat::attachmentModelTable();
        $chats = Wirechat::formatTableName('secret_chats');
        $name = static fn (string $kind): string => Wirechat::formatTableName('secret_'.$kind.'_guard');
        $secret = static fn (string $id): string => "EXISTS (SELECT 1 FROM {$chats} WHERE conversation_id = {$id})";
        $plain = "(NEW.body IS NULL OR (NEW.body NOT LIKE 'wcs1:%' AND NEW.body NOT LIKE 'wcenc:%') OR NEW.type = 'attachment')";
        $abort = "BEGIN SELECT RAISE(ABORT, 'A secret chat accepts only encrypted text'); END";

        DB::unprepared("CREATE TRIGGER {$name('insert')} BEFORE INSERT ON {$messages} WHEN {$secret('NEW.conversation_id')} AND {$plain} {$abort}");
        DB::unprepared("CREATE TRIGGER {$name('update')} BEFORE UPDATE OF body, type, conversation_id ON {$messages} WHEN "
            ."({$secret('NEW.conversation_id')} AND {$plain}) OR (NEW.conversation_id IS NOT NULL AND NEW.conversation_id <> OLD.conversation_id AND {$secret('OLD.conversation_id')}) {$abort}");

        $type = str_replace("'", "''", (new (Wirechat::messageModelClass()))->getMorphClass());
        $attached = "NEW.attachable_type = '{$type}' AND EXISTS (SELECT 1 FROM {$messages} m JOIN {$chats} s ON s.conversation_id = m.conversation_id WHERE m.id = NEW.attachable_id)";

        DB::unprepared("CREATE TRIGGER {$name('file_insert')} BEFORE INSERT ON {$files} WHEN {$attached} {$abort}");
        DB::unprepared("CREATE TRIGGER {$name('file_update')} BEFORE UPDATE OF attachable_id, attachable_type ON {$files} WHEN {$attached} {$abort}");
    }
};
