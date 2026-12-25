<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * Indexes for the "was this removed?" check made on every message read, and for
 * the foreign key checks made when a participant is deleted. Only adds indexes.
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
        foreach ($this->indexes() as [$table, , $name]) {
            if (Schema::hasTable($table) && Schema::hasIndex($table, $name)) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
            }
        }
    }

    /** @return list<array{string, list<string>, string}> */
    private function indexes(): array
    {
        return [
            // Without planner statistics SQLite answers these through the index on `type` alone.
            [Wirechat::actionModelTable(), ['actionable_id', 'actionable_type', 'type'], Wirechat::formatTableName('actions_target_type_idx')],
            [Wirechat::messageModelTable(), ['participant_id'], Wirechat::formatTableName('messages_participant_idx')],
            [Wirechat::messageReactionModelTable(), ['participant_id'], Wirechat::formatTableName('reactions_participant_idx')],
        ];
    }
};
