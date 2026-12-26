<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Support\LookupIndexes;

// Ordered windows for the active member preview and pending join requests.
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
            [Wirechat::participantModelTable(), ['conversation_id', 'exited_at', 'id'], Wirechat::formatTableName('participants_active_idx')],
            [Wirechat::joinRequestModelTable(), ['joinable_id', 'joinable_type', 'status', 'created_at', 'id'], Wirechat::formatTableName('join_requests_page_idx')],
        ];
    }
};
