<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * Indexes for lookups that otherwise read a whole table, or every message of a
 * conversation to sort them. Only adds indexes; no data or column changes.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->indexes() as [$table, $columns, $name]) {
            // An application or the database (MySQL indexes foreign keys) may have one already.
            if (Schema::hasTable($table) && ! Schema::hasIndex($table, $columns)) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($columns, $name));
            }
        }
    }

    /**
     * Reverse the migrations. Only the indexes created above are dropped.
     */
    public function down(): void
    {
        foreach ($this->indexes() as [$table, $columns, $name]) {
            if (Schema::hasTable($table) && Schema::hasIndex($table, $name)) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
            }
        }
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
