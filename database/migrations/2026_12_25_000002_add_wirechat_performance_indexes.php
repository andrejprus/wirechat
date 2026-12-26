<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\LookupIndexes;

/**
 * Indexes for lookups that otherwise read a whole table, or every message of a
 * conversation to sort them. Only adds indexes; no data or column changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new LookupIndexes(Schema::connection($this->getConnection())))->add($this->indexes());
    }

    public function down(): void
    {
        (new LookupIndexes(Schema::connection($this->getConnection())))->remove($this->indexes());
    }

    /** @return list<array{string, list<string>, string}> */
    private function indexes(): array
    {
        return [
            [Wirechat::groupModelTable(), ['conversation_id'], Wirechat::formatTableName('groups_conv_idx')],
            [Wirechat::participantModelTable(), ['participantable_id', 'participantable_type'], Wirechat::formatTableName('participants_morph_idx')],
            [Wirechat::messageModelTable(), ['conversation_id', 'created_at', 'id'], Wirechat::formatTableName('messages_conv_date_idx')],
            [Wirechat::messageModelTable(), ['reply_id'], Wirechat::formatTableName('messages_reply_idx')],
        ];
    }
};
