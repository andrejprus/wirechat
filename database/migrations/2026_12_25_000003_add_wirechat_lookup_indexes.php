<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\LookupIndexes;

/**
 * Indexes for the "was this removed?" check made on every message read, and for
 * the foreign key checks made when a participant is deleted. Only adds indexes.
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
            // Without planner statistics SQLite answers these through the index on `type` alone.
            [Wirechat::actionModelTable(), ['actionable_id', 'actionable_type', 'type'], Wirechat::formatTableName('actions_target_type_idx')],
            [Wirechat::messageModelTable(), ['participant_id'], Wirechat::formatTableName('messages_participant_idx')],
            [Wirechat::messageReactionModelTable(), ['participant_id'], Wirechat::formatTableName('reactions_participant_idx')],
        ];
    }
};
