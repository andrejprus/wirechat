<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Enums\MessageRequestStatus;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\LookupIndexes;

return new class extends Migration
{
    public function up(): void
    {
        $usesUuid = Wirechat::usesUuid();

        $schema = Schema::connection($this->getConnection());
        $schema->create(Wirechat::messageRequestModelTable(), function (Blueprint $table) use ($usesUuid, $schema) {
            $table->id();

            if ($usesUuid) {
                $table->uuid('conversation_id')->nullable();
            } else {
                $table->unsignedBigInteger('conversation_id')->nullable();
            }

            $table->foreign('conversation_id')
                ->references('id')
                ->on(Wirechat::conversationModelTable())
                ->nullOnDelete();

            $table->unsignedBigInteger('sender_id');
            $table->string('sender_type');

            $table->unsignedBigInteger('recipient_id');
            $table->string('recipient_type');

            $table->string('status')->default(MessageRequestStatus::PENDING->value)->index();

            $table->unsignedBigInteger('reviewed_by_id')->nullable();
            $table->string('reviewed_by_type')->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->json('data')->nullable();
            $table->timestamps();

            $names = new LookupIndexes($schema);
            foreach ([
                'wmr_conversation_status_idx' => ['conversation_id', 'status'],
                'wmr_sender_status_idx' => ['sender_id', 'sender_type', 'status'],
                'wmr_recipient_status_idx' => ['recipient_id', 'recipient_type', 'status'],
                'wirechat_message_requests_pair_index' => ['sender_id', 'sender_type', 'recipient_id', 'recipient_type'],
                'wmr_reviewed_by_idx' => ['reviewed_by_id', 'reviewed_by_type'],
            ] as $legacy => $columns) {
                $table->index($columns, $names->nameForCreate($table->getTable(), $legacy));
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Wirechat::messageRequestModelTable());
    }
};
