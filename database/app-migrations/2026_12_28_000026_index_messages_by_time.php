<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    private const string INDEX = 'admin_messages_created_at_index';

    public function up(): void
    {
        // The statistics count the messages of a period across every conversation.
        Schema::table((new (Wirechat::messageModelClass()))->getTable(), static fn (Blueprint $table) => $table->index('created_at', self::INDEX));
    }

    public function down(): void
    {
        Schema::table((new (Wirechat::messageModelClass()))->getTable(), static fn (Blueprint $table) => $table->dropIndex(self::INDEX));
    }
};
