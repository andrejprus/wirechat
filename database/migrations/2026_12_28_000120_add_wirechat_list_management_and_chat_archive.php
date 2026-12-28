<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(Wirechat::formatTableName('contact_lists'), function (Blueprint $table): void {
            // Encrypted, like the name.
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('shows_chip')->default(true);
            $table->boolean('is_default')->default(false);
        });

        // A member's own: the chat is out of their list, and of nobody else's.
        Schema::table(Wirechat::participantModelTable(), function (Blueprint $table): void {
            $table->timestamp('archived_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table(Wirechat::participantModelTable(), function (Blueprint $table): void {
            $table->dropColumn('archived_at');
        });

        Schema::table(Wirechat::formatTableName('contact_lists'), function (Blueprint $table): void {
            $table->dropColumn(['description', 'position', 'shows_chip', 'is_default']);
        });
    }
};
