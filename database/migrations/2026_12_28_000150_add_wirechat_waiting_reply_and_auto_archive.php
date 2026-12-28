<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(Wirechat::participantModelTable(), function (Blueprint $table): void {
            // "No reply needed": nothing up to this message waits for one.
            $table->unsignedBigInteger('reply_dismissed_id')->nullable();
            // Taken out of the archive by hand: inactivity counts from here again.
            $table->timestamp('unarchived_at')->nullable();
            // A draft exists in a browser of this member. The text stays there.
            $table->timestamp('drafted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table(Wirechat::participantModelTable(), function (Blueprint $table): void {
            $table->dropColumn(['reply_dismissed_id', 'unarchived_at', 'drafted_at']);
        });
    }
};
